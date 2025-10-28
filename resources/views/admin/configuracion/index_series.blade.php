@extends('adminlte::page')
@section('title', 'Clientes')

@section('content_header')
    <h1>Clientes</h1>
@stop

@section('content')
    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">                    
                    
            <form data-toggle="validator" method="POST" action="index.php/serNums/guardar">
            
                    <table class="table table-striped tabla">
                        <thead>
                        <tr>
                            <td><h4>Comprobantes</h4></td>
                            <td>4 dígitos</td>
                        </tr>
                        </thead>
                        <tbody>
                            <?php
//dd($tipo_documentos);
                            foreach ($tipo_documentos as $value) {
                            ?>
                            <tr>
                                <td><?php echo $value['tipo_documento'];?></td>
                                <td><div class="col-md-3"><input data-minlength="4" data-maxlength="4" class="form-control" type="text" name="<?php echo 'serie'.$value['id'];?>" value="<?php { echo $value['serie'];} ?>" /></div></td>
                                <td><input type="hidden" name="tipo_documento_id" value="<?php echo $value['id'];?>"/></td>
                            </tr>
                            <?php
                            }
                            ?>
                        </tbody>
                </table>
                <div align="center">
                    <input type="hidden" name="empresa_id" value="<?php echo $empresa['id']?>"/>
                    <input type="submit" class="btn btn-primary" value="Guardar">
                </div>
               </form> 
        </div>   
        <!-- /.container-fluid -->
    </div>
    <!-- /.content -->
@stop

@section('css')
    <!--link rel="stylesheet" href="/css/admin_custom.css"-->
@stop
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Inputmask', true)
@section('plugins.Toastr', true)

@section('js')
    
@stop
