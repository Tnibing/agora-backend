<?php

namespace App\Http\Controllers\Admin;

use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Account deletion requests sent by users from their profile.
 * "Delete" on a request deletes the user's account (and with it the request).
 *
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class UserDeleteRequestCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup()
    {
        CRUD::setModel(\App\Models\UserDeleteRequest::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/user-delete-request');
        CRUD::setEntityNameStrings('petición de eliminación', 'peticiones de eliminación');
    }

    protected function setupListOperation()
    {
        $this->crud->orderBy('created_at', 'asc');

        $this->crud->addColumn([
            'name' => 'user_id',
            'type' => 'select',
            'label' => 'Usuario',
            'entity' => 'user',
            'model' => \App\Models\User::class,
            'attribute' => 'email',
        ]);

        $this->crud->addColumn([
            'name' => 'created_at',
            'type' => 'datetime',
            'label' => 'Fecha solicitud',
        ]);
    }

    public function destroy($id)
    {
        // This replaces Backpack's own destroy(), so the access check must be repeated here.
        $this->crud->hasAccessOrFail('delete');

        $deleteRequest = $this->crud->model->findOrFail($id);

        abort_if($deleteRequest->user_id === backpack_user()->id, 403, 'No puedes eliminar tu propia cuenta desde el panel.');
        abort_if($deleteRequest->user?->isLastAdmin(), 403, 'No se puede eliminar al último administrador.');

        // Deleting the model (not a query) fires User::deleted, which removes the
        // profile image and API tokens. The request row goes with the user (cascade).
        $deleteRequest->user?->delete();

        return '1';
    }
}
