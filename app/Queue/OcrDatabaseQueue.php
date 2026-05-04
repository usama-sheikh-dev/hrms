<?php

namespace App\Queue;

use Carbon\Carbon;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\Log;

class OcrDatabaseQueue extends DatabaseQueue
{
    /**
     * Build the database record array for the given job.
     *
     * @param  string|null  $queue
     * @param  string  $payload
     * @param  int  $availableAt
     * @param  int  $attempts
     * @return array
     */
    protected function buildDatabaseRecord($queue, $payload, $availableAt, $attempts = 0)
    {
        Log::info("OcrDatabaseQueue buildDatabaseRecord - raw availableAt: {$availableAt}");
        
        // Convert Unix timestamp to Carbon instance
        // $availableAt is already a Unix timestamp from parent's availableAt() method
        // Ensure it's a valid timestamp (not too far in the future, e.g., more than 1 year from now)
        $oneYearFromNow = Carbon::now()->addYears(1)->getTimestamp();
        if ($availableAt > $oneYearFromNow) {
            Log::warning("Invalid availableAt timestamp: {$availableAt}, using current time instead. Max allowed: {$oneYearFromNow}");
            $availableAtTimestamp = Carbon::now();
        } else {
            $availableAtTimestamp = Carbon::createFromTimestamp($availableAt);
        }
        $createdAtTimestamp = Carbon::now();

        Log::info("OcrDatabaseQueue buildDatabaseRecord - converted availableAt: {$availableAtTimestamp->toDateTimeString()}");

        return [
            'queue' => $queue,
            'payload' => $payload,
            'attempts' => $attempts,
            'reservedAt' => null, // camelCase column name - timestamp
            'availableAt' => $availableAtTimestamp, // camelCase column name - timestamp
            'createdAt' => $createdAtTimestamp, // camelCase column name - timestamp
        ];
    }

    /**
     * Get the next available job for the queue.
     *
     * @param  string|null  $queue
     * @return \Illuminate\Contracts\Queue\Job|null
     */
    public function pop($queue = null)
    {
        $queue = $this->getQueue($queue);
        
        Log::info('OcrDatabaseQueue::pop - Attempting to pop job', [
            'queue' => $queue,
            'table' => $this->table,
        ]);

        return $this->database->transaction(function () use ($queue) {
            if ($job = $this->getNextAvailableJob($queue)) {
                Log::info('OcrDatabaseQueue::pop - Job found, marshaling', [
                    'queue' => $queue,
                    'jobId' => $job->ocrJobId ?? 'unknown',
                ]);
                return $this->marshalJob($queue, $job);
            } else {
                Log::debug('OcrDatabaseQueue::pop - No job found', [
                    'queue' => $queue,
                ]);
            }
        });
    }

    /**
     * Get the next available job for the queue.
     *
     * @param  string|null  $queue
     * @return object|null
     */
    protected function getNextAvailableJob($queue)
    {
        $queueName = $this->getQueue($queue);
        $now = Carbon::now();
        
        // Log available jobs count for debugging
        $availableCount = $this->database->table($this->table)
            ->where('queue', $queueName)
            ->whereNull('reservedAt')
            ->where('availableAt', '<=', $now)
            ->count();
            
        Log::info('OcrDatabaseQueue::getNextAvailableJob - Checking for jobs', [
            'queue' => $queueName,
            'available_jobs' => $availableCount,
            'current_time' => $now->toDateTimeString(),
        ]);
        
        $job = $this->database->table($this->table)
            ->lockForUpdate()
            ->where('queue', $queueName)
            ->where(function ($query) {
                $this->isAvailable($query);
                $this->isReservedButExpired($query);
            })
            ->orderBy('ocrJobId', 'asc')
            ->first();

        if ($job) {
            Log::info('OcrDatabaseQueue::getNextAvailableJob - Job found', [
                'jobId' => $job->ocrJobId,
                'queue' => $queueName,
                'availableAt' => $job->availableAt,
                'reservedAt' => $job->reservedAt,
            ]);
        } else {
            Log::debug('OcrDatabaseQueue::getNextAvailableJob - No job found', [
                'queue' => $queueName,
            ]);
        }

        return $job ? (object) $job : null;
    }

    /**
     * Modify the query to check for available jobs.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return void
     */
    protected function isAvailable($query)
    {
        $query->where(function ($query) {
            $query->whereNull('reservedAt')
                  ->where('availableAt', '<=', Carbon::now());
        });
    }

    /**
     * Modify the query to check for jobs that are reserved but have expired.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return void
     */
    protected function isReservedButExpired($query)
    {
        $expiration = Carbon::now()->subSeconds($this->retryAfter);

        $query->orWhere(function ($query) use ($expiration) {
            $query->whereNotNull('reservedAt')
                  ->where('reservedAt', '<=', $expiration);
        });
    }

    /**
     * Marshal the reserved job into a Job instance.
     *
     * @param  string  $queue
     * @param  object  $job
     * @return \App\Queue\OcrDatabaseJob
     */
    protected function marshalJob($queue, $job)
    {
        $job = $this->markJobAsReserved($job);

        return new OcrDatabaseJob(
            $this->container,
            $this,
            $job,
            $this->connectionName,
            $queue
        );
    }

    /**
     * Mark the given job ID as reserved.
     *
     * @param  object  $job
     * @return object
     */
    protected function markJobAsReserved($job)
    {
        $reservedAt = Carbon::now();
        
        $this->database->table($this->table)
            ->where('ocrJobId', $job->ocrJobId)
            ->update([
                'reservedAt' => $reservedAt,
                'attempts' => $job->attempts + 1,
            ]);

        $job->attempts++;
        $job->reservedAt = $reservedAt;

        return $job;
    }

    /**
     * Delete a reserved job from the reserved queue.
     *
     * @param  string  $queue
     * @param  string  $id
     * @return void
     */
    public function deleteReserved($queue, $id)
    {
        $this->database->table($this->table)->where('ocrJobId', $id)->delete();
    }

    /**
     * Release a reserved job back onto the queue.
     *
     * @param  string  $queue
     * @param  object  $job
     * @param  int  $delay
     * @return mixed
     */
    public function release($queue, $job, $delay)
    {
        $availableAt = $this->availableAt($delay);
        $availableAtTimestamp = is_int($availableAt) 
            ? Carbon::createFromTimestamp($availableAt) 
            : $availableAt;
            
        return $this->database->table($this->table)->where('ocrJobId', $job->ocrJobId)->update([
            'reservedAt' => null,
            'availableAt' => $availableAtTimestamp,
        ]);
    }

    /**
     * Delete and release a reserved job back onto the queue.
     *
     * @param  string  $queue
     * @param  object  $job
     * @param  int  $delay
     * @return void
     */
    public function deleteAndRelease($queue, $job, $delay)
    {
        $availableAt = $this->availableAt($delay);
        $availableAtTimestamp = is_int($availableAt) 
            ? Carbon::createFromTimestamp($availableAt) 
            : $availableAt;
            
        $this->database->table($this->table)->where('ocrJobId', $job->ocrJobId)->update([
            'reservedAt' => null,
            'availableAt' => $availableAtTimestamp,
        ]);
    }
}
