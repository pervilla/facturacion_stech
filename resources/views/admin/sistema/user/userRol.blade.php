@extends('adminlte::page')

@section('title', 'Usuario y Roles')

@section('content_header')
    <h1 class="m-0 text-dark">Usuario y Roles</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">                
                <div class="card-header">
                    <h3 class="card-title">{{ $user->name }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.user.asignar.update', $user->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="form-group">
                            @foreach($roles as $role)
                            <div class="form-check">
                                <input type="checkbox" 
                                       name="roles[]" 
                                       value="{{ $role->id }}" 
                                       id="role_{{ $role->id }}"
                                       class="form-check-input"
                                       {{ $user->hasAnyRole($role->id) ? 'checked' : '' }}>
                                <label class="form-check-label" for="role_{{ $role->id }}">
                                    {{ $role->name }}
                                </label>
                            </div>
                            @endforeach
                        </div>
                        
                        <button type="submit" class="btn btn-primary mt-3">Asignar Roles</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop