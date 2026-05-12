<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;

class HrmsDeleteAction extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->modalCancelAction(fn (Action $action): Action => $action->extraAttributes([
            'class' => 'hrms-modal-btn hrms-modal-btn-cancel',
        ], merge: true));

        $this->modalSubmitAction(fn (Action $action): Action => $action->extraAttributes([
            'class' => 'hrms-modal-btn hrms-modal-btn-danger',
        ], merge: true));
    }
}
