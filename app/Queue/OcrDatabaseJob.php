<?php

namespace App\Queue;

use Illuminate\Queue\Jobs\DatabaseJob;
use Illuminate\Contracts\Queue\Job as JobContract;

class OcrDatabaseJob extends DatabaseJob
{
    /**
     * Get the job identifier.
     *
     * @return string
     */
    public function getJobId()
    {
        return $this->job->ocrJobId;
    }

    /**
     * Delete the job from the queue.
     *
     * @return void
     */
    public function delete()
    {
        // Call grandparent Job::delete() to set $this->deleted = true
        // Don't call parent::delete() because it tries to use $this->job->id
        // which doesn't exist in our custom queue (we use ocrJobId)
        $this->deleted = true;
        
        // Delete from database using our custom ocrJobId
        $this->database->deleteReserved($this->queue, $this->job->ocrJobId);
    }

    /**
     * Release the job back into the queue.
     *
     * @param  int  $delay
     * @return void
     */
    public function release($delay = 0)
    {
        // Call grandparent Job::release() to set $this->released = true
        // Don't call parent::release() because it tries to use $this->job->id
        $this->released = true;
        
        // Release back to queue using our custom ocrJobId
        $this->database->release($this->queue, $this->job, $delay);
    }
}
