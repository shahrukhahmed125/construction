<?php

namespace App\Models\Concerns;

/**
 * Assigns an ERP-style code after the model has been persisted.
 */
trait GeneratesCode
{
    /**
     * Persist the model's generated code.
     */
    public function assignGeneratedCode(): void
    {
        $this->code = $this->generateCode();
        $this->save();
    }

    /**
     * Build the ERP-style code for this record.
     */
    abstract public function generateCode(): string;
}
