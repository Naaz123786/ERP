<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $isLoggedIn = auth()->check();

        $contact = config('erp.contact', [
            'name'    => 'Customer Support Desk',
            'phone'   => '9876543210',
            'email'   => 'support@example.com',
            'address' => '101, Enterprise Business Park, Main Ring Road, Suite 402, City Center 395001',
        ]);

        $mapQuery = urlencode($contact['address']);

        return view('pages.contact', compact('isLoggedIn', 'contact', 'mapQuery'));
    }

    public function technical(Request $request)
    {
        $isLoggedIn = auth()->check();

        $technicalInfo = [
            'name'        => 'Technical Support Engineer',
            'role'        => 'System Specialist (Dummy)',
            'phone'       => '9876543211',
            'email'       => 'tech-support@example.com',
            'anydesk'     => 'https://anydesk.com/en/downloads',
            'teamviewer'  => 'https://www.teamviewer.com/en/download/',
        ];

        return view('pages.technical', compact('isLoggedIn', 'technicalInfo'));
    }
}
