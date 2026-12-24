<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function notifications(Request $r)
    {
        return DB::table('library_notifications')->where('user_id', $r->user()->id)->latest('id')->paginate(50)
            ->through(function ($row) {
                $row->data = json_decode($row->data, true);

                return $row;
            });
    }
}
