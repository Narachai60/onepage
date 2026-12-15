<?php

namespace App\Services\Publishing;

use App\Models\PublishLog;
use App\Models\Submission;
use App\Models\User;

class PublishingService
{
    public function __construct(
        protected FacebookPublisher $facebookPublisher,
        protected WebsitePublisher $websitePublisher
    ) {}

    /**
     * Publish an approved submission to all selected channels.
     *
     * Supports both `publish($submission, $reviewer, $channels)` and
     * `publish($submission, $channels)` call signatures.
     */
    public function publish(Submission $submission, User|array|null $reviewer = null, ?array $channels = null): Submission
    {
        $now = now();

        if (is_array($reviewer) && $channels === null) {
            $channels = $reviewer;
            $reviewer = null;
        }

        if ($reviewer instanceof User) {
            $submission->reviewed_by = $reviewer->id;
        }

        $submission->reviewed_at = $submission->reviewed_at ?? $now;
        $submission->reject_reason = null;

        $targetChannels = $this->resolveChannels($submission, $channels);

        foreach ($targetChannels as $channel) {
            $this->publishChannel($submission, $channel);
        }

        $this->syncSubmissionStatus($submission, $targetChannels, $now);

        return $submission->fresh(['publishLogs', 'reviewer', 'template']);
    }

    /**
     * Retry only channels that previously failed (or have not succeeded yet).
     *
     * Supports both `retryFailedChannels($submission, $reviewer, $channel)` and
     * `retryFailedChannels($submission, $channel)` call signatures.
     */
    public function retryFailedChannels(Submission $submission, User|string|null $reviewer = null, ?string $channel = null): Submission
    {
        $now = now();

        if (is_string($reviewer) && $channel === null) {
            $channel = $reviewer;
            $reviewer = null;
        }

        if ($reviewer instanceof User) {
            $submission->reviewed_by = $reviewer->id;
        }

        $requiredChannels = $this->resolveChannels($submission, null);
        $succeededChannels = $this->getSucceededChannels($submission);

        $channelsToRetry = array_values(array_diff($requiredChannels, $succeededChannels));

        if ($channel !== null) {
            $channelsToRetry = in_array($channel, [PublishLog::CHANNEL_FACEBOOK, PublishLog::CHANNEL_WEBSITE], true)
                ? [$channel]
                : [];
        }

        foreach ($channelsToRetry as $retryChannel) {
            $this->publishChannel($submission, $retryChannel);
        }

        $this->syncSubmissionStatus($submission, $requiredChannels, $now);

        return $submission->fresh(['publishLogs', 'reviewer', 'template']);
    }

    /**
     * Test Facebook Graph API connection using stored settings.
     *
     * @return array{ok: bool, mode: string, message: string, details: array}
     */
    public function testFacebookConnection(): array
    {
        return $this->facebookPublisher->testConnection();
    }

    /**
     * Test Website publishing endpoint using stored settings.
     *
     * @return array{ok: bool, mode: string, message: string, details: array}
     */
    public function testWebsiteConnection(): array
    {
        return $this->websitePublisher->testConnection();
    }

    /**
     * @return array<int, string>
     */
    protected function resolveChannels(Submission $submission, ?array $channels): array
    {
        if ($channels !== null) {
            return array_values(array_intersect(
                $channels,
                [PublishLog::CHANNEL_FACEBOOK, PublishLog::CHANNEL_WEBSITE]
            ));
        }

        $selected = [];
        if ($submission->publish_to_facebook) {
            $selected[] = PublishLog::CHANNEL_FACEBOOK;
        }
        if ($submission->publish_to_website) {
            $selected[] = PublishLog::CHANNEL_WEBSITE;
        }

        return $selected;
    }

    protected function publishChannel(Submission $submission, string $channel): ?PublishLog
    {
        return match ($channel) {
            PublishLog::CHANNEL_FACEBOOK => $this->facebookPublisher->publish($submission),
            PublishLog::CHANNEL_WEBSITE => $this->websitePublisher->publish($submission),
            default => null,
        };
    }

    /**
     * @return array<int, string>
     */
    protected function getSucceededChannels(Submission $submission): array
    {
        return $submission->publishLogs()
            ->where('status', PublishLog::STATUS_SUCCESS)
            ->pluck('channel')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $requiredChannels
     */
    protected function syncSubmissionStatus(Submission $submission, array $requiredChannels, $timestamp): void
    {
        $succeededChannels = $this->getSucceededChannels($submission);
        $missingChannels = array_diff($requiredChannels, $succeededChannels);

        if (empty($missingChannels)) {
            $submission->status = Submission::STATUS_PUBLISHED;
            $submission->published_at = $submission->published_at ?? $timestamp;
        } else {
            $submission->status = Submission::STATUS_PARTIAL_FAILED;
            if (! empty($succeededChannels)) {
                $submission->published_at = $submission->published_at ?? $timestamp;
            }
        }

        $submission->save();
    }
}
