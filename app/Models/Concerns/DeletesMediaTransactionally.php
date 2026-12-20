<?php

namespace App\Models\Concerns;

trait DeletesMediaTransactionally
{
    public function delete(): ?bool
    {
        if (! $this->exists) {
            return parent::delete();
        }

        return $this->getConnection()->transaction(function (): ?bool {
            if (! $this->setKeysForSaveQuery($this->newModelQuery())->lockForUpdate()->first()) {
                return null;
            }

            return parent::delete();
        });
    }
}
