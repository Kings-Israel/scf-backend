<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemConfigurations;
use Illuminate\Support\Facades\Validator;

class SystemCofigController extends Controller
{
    public function storeSystemConfigurations(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page_title' => ['required', 'string', 'max:255']
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        $yofconfig = SystemConfigurations::first();

        if(!$yofconfig){
            $yofconfig = new SystemConfigurations();
        }

        if ($request->hasFile('admin_logo')) {
            $yofconfig->web_logo = config('app.url').'/storage/'.$request->file('admin_logo')->store('web_settings', 'public');
        }

        if ($request->hasFile('favicon')) {
            $yofconfig->web_favicon = config('app.url').'/storage/'.$request->file('favicon')->store('web_settings', 'public');
        }

        // Handle text fields
        $yofconfig->page_title = $request->page_title;
        $yofconfig->weekly_off = $request->weekly_off;
        $yofconfig->date_format = $request->date_format;
        $yofconfig->help_contact_number = $request->contact_no;
        $yofconfig->help_whatsapp_number = $request->whatsapp_no;
        $yofconfig->help_contact_email = $request->contact_email;
        $yofconfig->admin_maker_checker = ($request->admin_maker_checker === true) ? 1 : 0;
        $yofconfig->save();

        if ($yofconfig) {
            return response()->json(['message' => 'System configuration saved successfully'], 201);
        } else {
            return response()->json(['message' => 'System configuration failed to save'], 500);
        }
    }

    public function getSystemConfigurations()
    {
        $yofconfig = SystemConfigurations::first();

        return response()->json($yofconfig);
    }
}
