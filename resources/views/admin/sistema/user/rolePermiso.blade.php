@extends('adminlte::page')

@section('title', 'Roles y Permisos')

@section('content_header')
    <h1 class="m-0 text-dark">Roles y Permisos</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">                
                <div class="card-header">
                    <h3 class="card-title">{{ $role->name }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.user.rol.update', $role->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="form-group">
                            @foreach($permisos as $permiso)
                            <div class="form-check">
                                <input type="checkbox" 
                                       name="permisos[]" 
                                       value="{{ $permiso->id }}" 
                                       id="permiso_{{ $permiso->id }}"
                                       class="form-check-input"
                                       {{ $role->hasPermissionTo($permiso->id) ? 'checked' : '' }}>
                                <label class="form-check-label" for="permiso_{{ $permiso->id }}">
                                    {{ $permiso->name }}
                                </label>
                            </div>
                            @endforeach
                        </div>
                        
                        <button type="submit" class="btn btn-primary mt-3">Asignar Permisos</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop