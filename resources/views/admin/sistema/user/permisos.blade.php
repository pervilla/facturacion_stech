@extends('adminlte::page')
@section('title', 'Permisos')

@section('content_header')
@stop

@section('content')
<!-- Main content -->
<div class="content">
    <div class="container-fluid">
        <div style="height: 5px;"></div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Administración de Permisos</h3>
                        <div class="card-tools align-items-end">
                            <x-adminlte-button id="nuevo" theme="primary" label="Nuevo" icon="fas fa-key" data-toggle="modal" data-target="#modalNuevo" />
                        </div>
                    </div>
                    {{-- Setup data for datatables --}}
                    @php
                    $heads = [
                    'ID',
                    'Nombre',
                    ['label' => 'Acciones', 'no-export' => true, 'width' => 5],
                    ];
                    
                    $btnEdit = '<button class="btn btn-xs btn-default text-primary mx-1 shadow" title="Edit">
                        <i class="fa fa-lg fa-fw fa-pen"></i>
                    </button>';
                    $btnDelete = '<button class="btn btn-xs btn-default text-danger mx-1 shadow" title="Delete">
                        <i class="fa fa-lg fa-fw fa-trash"></i>
                    </button>';
                    $btnDetails = '<button class="btn btn-xs btn-default text-teal mx-1 shadow" title="Details">
                        <i class="fa fa-lg fa-fw fa-eye"></i>
                    </button>';
                    
                    $config = [                    
                    'order' => [[1, 'asc']],
                    'columns' => [null, null, null, ['orderable' => false]],
                    ];
                    @endphp
                    <div class="card-body table-responsive">
                        {{-- Minimal example / fill data using the component slot --}}
                        <x-adminlte-datatable id="table1" :heads="$heads" head-theme="dark" :config="$config"
                        striped hoverable bordered compressed>
                            @foreach($permisos as $permiso)
                            <tr>
                                <td>{{ $permiso->id }}</td>
                                <td>{{ $permiso->name }}</td>
                                <td><a href="{{route('admin.user.permiso.edit', $permiso)}}" class="btn btn-xs btn-default text-primary mx-1 shadow" title="Edit">
                                <i class="fa fa-lg fa-fw fa-pen"></i>
                                </a>
                            <form style="display: inline" action="{{route('admin.user.permiso.destroy',$permiso)}}" method="POST" class="formEliminar">
                                @method('DELETE') @csrf
                                {!!$btnDelete!!}
                            </form>
                            </td>
                            </tr>
                            @endforeach
                        </x-adminlte-datatable>
                    </div>
                </div>
                <!-- /.card -->
            </div>
            <!-- /.col-md-12 -->                
        </div>
        <!-- /.row -->
    </div>
    <!-- /.container-fluid -->
</div>
<!-- /.content -->
<x-adminlte-modal id="modalNuevo" title="Nuevo Permiso" size="lg" theme="primary" icon="fas fa-plus">
<form action="{{route('admin.user.permiso.store')}}" method="POST">
    <div class="row">
        <x-adminlte-input name="name" label="Nombre" placeholder="Nombre del Permiso" fgroup-class="col-md-6" disabled-feedback />
    </div>
    @method('POST') @csrf
    <x-adminlte-button type="submit" label="Guardar" theme="success" icon="fas fa-save" />
</form>
</x-adminlte-modal>
@stop

@section('css')
<!--link rel="stylesheet" href="/css/admin_custom.css"-->
<style>
    .dataTables_filter {
        float: right;
    }
    
    .dataTables_info {
        float: left;
    }
</style>

@stop
@section('plugins.Daterangepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Inputmask', true)
@section('plugins.Toastr', true)

@section('js')
<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        
        
    });
</script>
@stop
