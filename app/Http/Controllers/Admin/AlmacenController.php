<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Almacene;
use App\Models\AlmacenUser;
use App\Models\User;
use Carbon\Carbon;
use App\Models\Caja;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Str;

class AlmacenController extends Controller
{
    public function index()
    {
        return view('admin.almacen.locales.index');
    }
    public function list()
    {
        $categoria = Almacene::all();
        return DataTables::of($categoria)->toJson();
    }
    public function store(Request $request)
    {
        Almacene::updateOrCreate(
            [
                'alm_id' => $request->alm_id
            ],
            [
                'alm_nombre' => Str::upper($request->alm_nombre),
                'alm_direccion' => $request->alm_direccion,
                'alm_encargado' => $request->alm_encargado,
                'alm_telefono' => $request->alm_telefono,
                'alm_principal' => $request->alm_principal,
                'alm_estado' => $request->alm_estado,
                'alm_color' => $request->alm_color
            ]
        );
    }

    public function listUser()
    {
        return view('admin.almacen.users.index');
    }
    public function listUserAlm(Request $request)
    {
        $users = User::query()
            ->addSelect([
                'alm_id' => AlmacenUser::query()
                    ->select('alm_id')
                    ->whereColumn('almacen_user.id_user', 'users.id')
                    ->where('almacen_user.alm_id', $request->alm_id)
                    ->take(1)
            ])
            ->get();
        return DataTables::of($users)->toJson();
    }
    public function storeUser(Request $request)
    {
        $dlesson = AlmacenUser::where('alm_id', $request->alm_id)
            ->where('id_user', $request->user_id)->count();
        if ($dlesson==1) {
            AlmacenUser::where('alm_id', $request->alm_id)
            ->where('id_user', $request->user_id)->delete();
        } else {
            $dataClient = new AlmacenUser;
            $dataClient->alm_id    = $request->alm_id;
            $dataClient->id_user = $request->user_id;
            $dataClient->save();
        }
    }  
}
