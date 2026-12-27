@extends('adminlte::page')
@section('title', 'Empresa')

@section('content_header')

@stop
@section('content')
<div class="content">
    <div class="content-fluid">        
        <div class="row mt-sm-4">
            <div class="col-12 col-md-12 col-lg-6">
                <div class="card profile-widget">
                  <form method="post" class="needs-validation" novalidate="" action="{{ route('admin.profile.update') }}">
                    @csrf
                    <div class="card-header">
                      <h4>Editar perfil</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                          <div class="form-group col-12">
                            <label>Nombres</label>
                            <input type="text" name="name" class="form-control" value="{{ Auth::user()->name }}" required="">                        
                          </div>                      
                        </div>
                        <div class="row">
                          <div class="form-group col-12">
                            <label>Correo electrónico</label>
                            <input type="email" name="email" class="form-control" value="{{Auth::user()->email}}" required="">                       
                          </div>                      
                        </div>
                        <div class="row">
                          <div class="form-group col-12">
                            <label>Teléfono / WhatsApp</label>
                            <input type="text" name="telefono" class="form-control" value="{{ old('telefono', Auth::user()->telefono ?? '') }}" placeholder="Ej: 987654321">
                            <small class="text-muted">Se usa para notificaciones por WhatsApp si están habilitadas.</small>
                          </div>
                        </div>                    
                    </div>
                    @can('admin.user.rol')
  //es un editor
@endcan                   
                    
                    <div class="card-footer text-right">
                      <button class="btn btn-primary">Guardar cambios</button>
                    </div>
                  </form>
                </div>
            </div>
            <div class="col-12 col-md-12 col-lg-6">
                <div class="card">
                    
                    @if($errors->any())
                    @foreach($errors->all() as $error)
                    <div class="alert alert-danger alert-dismissible show fade">
                        <div class="alert-body">
                            <button class="close" data-dismiss="alert">
                                <span>&times;</span>
                            </button>
                            {{ $error }}
                        </div>
                    </div>
                    @endforeach

                    @endif

                    @if (Session::has('success'))
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> {{ Session::get('success') }}
                        </div>
                    @endif

                  <form method="post" class="needs-validation" novalidate="" action="{{ route('admin.password.update') }}">
                    @csrf
                    <div class="card-header">
                      <h4>Cambiar Contraseña</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                          <div class="form-group col-12">
                            <label>Contraseña Actual</label>
                            <input type="password" name="current_password" class="form-control" required="">                        
                          </div>                      
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6 col-12">
                              <label>Nueva Contraseña</label>
                              <input type="password" name="password" class="form-control" required="">                        
                            </div>                      
                          
                            <div class="form-group col-md-6 col-12">
                              <label>Confirmar Contraseña</label>
                              <input type="password" name="password_confirmation" class="form-control" required="">                        
                            </div>                      
                          </div>
                                          
                    </div>
                    <div class="card-footer text-right">
                      <button class="btn btn-primary">Cambiar la Contraseña</button>
                    </div>
                  </form>
                </div>
            </div>
        </div>
        

    </div>
</div>
@stop
