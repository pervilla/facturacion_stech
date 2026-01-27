@extends('adminlte::page')

@section('title', 'Nueva Empresa / Sede')

@section('content_header')
    <h1><i class="fas fa-plus text-primary"></i> Nueva Empresa / Sede</h1>
@stop

@section('content')
    <form action="{{ route('admin.empresa.store') }}" method="POST">
        @csrf

        @include('admin.configuracion.empresas.partials.form')

        <div class="card mt-3">
            <div class="card-body py-2 d-flex justify-content-end">
                <a href="{{ route('admin.empresa.index') }}" class="btn btn-default mr-2">Cancelar</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save mr-1"></i> Guardar Sede
                </button>
            </div>
        </div>
    </form>

    {{-- Modal para Logo (usado en el partial) --}}
    <x-adminlte-modal id="modalLogo" title="Subir Logo" size="lg" theme="teal" icon="fas fa-camera">
        <form action="{{ route('admin.empresa.store_image') }}" method="POST" enctype="multipart/form-data"
            id="image-upload" class="dropzone">
            @csrf
        </form>
        <x-slot name="footerSlot">
            <x-adminlte-button theme="danger" label="Cerrar" data-dismiss="modal" />
        </x-slot>
    </x-adminlte-modal>
@stop

@section('plugins.Dropzone', true)

@section('js')
    <script>
        Dropzone.autoDiscover = false;
        var dropzone = new Dropzone('#image-upload', {
            maxFilesize: 1,
            acceptedFiles: ".jpeg,.jpg,.png",
            maxFiles: 1,
            success: function(file, response) {
                $('#logo_preview').attr('src', '/images/' + response['success']);
                $('#foto').val(response['success']);
            }
        });
    </script>
@stop
