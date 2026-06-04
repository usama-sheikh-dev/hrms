<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;

class HrmsDisableAction extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Disable employee'));
        $this->modalHeading(__('Disable employee'));
        $this->modalDescription(__('The employee will be removed from the active list. Their record is kept and linked login access is turned off.'));
        $this->modalSubmitActionLabel(__('Disable'));

        $this->modalCancelAction(fn (Action $action): Action => $action->extraAttributes([
            'class' => 'hrms-modal-btn hrms-modal-btn-cancel',
        ], merge: true));

        $this->modalSubmitAction(fn (Action $action): Action => $action->extraAttributes([
            'class' => 'hrms-modal-btn hrms-modal-btn-danger',
        ], merge: true));
    }
}
