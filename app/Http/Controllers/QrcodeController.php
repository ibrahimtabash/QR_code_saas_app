<?php

namespace App\Http\Controllers;

use App\Models\Qrcode;
use Illuminate\Http\Request;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use App\Http\Requests\StoreQrcodeRequest;
use App\Http\Requests\UpdateQrcodeRequest;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class QrcodeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // $qrcodes = Qrcode::paginate(3);
        $qrcodes = auth()->user()->qrcodes()->paginate(3);
        return view('qrcodes.index', compact('qrcodes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('qrcodes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQrcodeRequest $request)
    {
        $data = $request->validated();

        $data['user_id'] = auth()->user()->id;
        $qrcode = Qrcode::create($data);
        $qrcode->qr_code_path = $this->saveQrcode($qrcode);
        $qrcode->save();
        //decrement the user number of hearts

        if (auth()->user()->number_of_qrcodes <= 0) {
            return back()->withErrors([
                'content' => 'number of QR code = 0.'
            ]);
        }
        auth()->user()->decrement('number_of_qrcodes');
        return to_route('qrcodes.index')->with('success', 'Qrcode added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Qrcode $qrcode)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Qrcode $qrcode)
    {
        return view('qrcodes.edit')->with('qrcode', $qrcode);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQrcodeRequest $request, Qrcode $qrcode)
    {
        $data = $request->validated();

        $data['user_id'] = auth()->user()->id;
        $qrcode->update($data);
        $qrcode->qr_code_path = $this->saveQrcode($qrcode);
        $qrcode->save();

        if (auth()->user()->number_of_qrcodes <= 0) {
            return back()->withErrors([
                'content' => 'number of QR code = 0.'
            ]);
        }
        //decrement the user number of hearts
        auth()->user()->decrement('number_of_qrcodes');
        return to_route('qrcodes.index')->with('success', 'Qrcode updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Qrcode $qrcode)
    {
        if (auth()->user()->qrcodes->contains($qrcode)) {
            // remove the qr code image from the storage
            $this->removeQrcodeFromStorage($qrcode->qr_code_path);
            // delete the qr code from our database
            $qrcode->delete();
            return to_route('qrcodes.index')->with('success', 'Qrcode deleeted successfully.');
        }else {
            return to_route('qrcodes.index')->with('error', "Something went wrong try again later.");
        }
    }



    /**
     * Creates and save the qr code in the storage
     *
     * @param [type] $qrcode
     * @return void
     */
    public function saveQrcode($qrcode) {
        $builder = new Builder(
            writer: new PngWriter(),
            data: $qrcode->content,
            size: 150,
        );

        $qrCode = $builder->build();

        // define the path
        $qrCodePath = 'qr_codes/'.$qrcode->id .'.png';

        // save the qr code
        Storage::disk('public')->put($qrCodePath, $qrCode->getString());

        // return the file path
        return 'storage/'.$qrCodePath; // 'storage/public/qr_codes/1.png'

    }

    /**
     * Remove the qr code from storage
     *
     * @param [type] $qrcodeFile
     * @return void
     */
    public function removeQrcodeFromStorage($qrcodeFile)
    {
        $path = public_path($qrcodeFile);
        if(File::exists($path)) {
            File::delete($path);
        }
    }
}