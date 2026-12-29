<?php
namespace App\Http\Controllers;
use App\Models\{Company, Payment, User};
use App\Http\Requests\{CompanyRequest, CreatePaymentOrderRequest, ImportAttendanceRequest, VerifyPaymentRequest};
use App\Services\{AttendanceService, CompanyService, PaymentService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Maatwebsite\Excel\Facades\Excel;

class ExtraController extends Controller
{
    public function companies() { return view('companies', ['companies' => Company::all()]); }

    public function addCompany(CompanyRequest $r, CompanyService $service)
    {
        $service->create($r->validated());
        return back()->with('ok', 'Company added');
    }

    public function updateCompany(CompanyRequest $r, Company $company, CompanyService $service)
    {
        $service->update($company, $r->validated());
        return back()->with('ok', 'Company updated');
    }

    public function deleteCompany(Company $company, CompanyService $service)
    {
        $service->delete($company);
        return back()->with('ok', 'Company deleted');
    }

    // Columns: code, date (YYYY-MM-DD), status (present / absent / half). First row is the heading.
    public function import(ImportAttendanceRequest $r, AttendanceService $service)
    {
        $rows = Excel::toArray(new \stdClass, $r->file('file'))[0] ?? [];
        $result = $service->import($rows);
        return back()->with('ok', "Imported {$result['saved']} rows".($result['skipped'] ? '. Skipped rows: '.implode(', ', array_slice($result['skipped'], 0, 20)) : ''));
    }

    public function google()
    {
        if (!config('services.google.client_id')) return redirect('/login')->withErrors('Set the Google keys in .env first');
        return Socialite::driver('google')->redirect();
    }

    // Only existing users can sign in: Google never creates an account
    public function googleCallback(Request $r)
    {
        try { $g = Socialite::driver('google')->user(); }
        catch (\Exception) { return redirect('/login')->withErrors('Google login failed'); }
        $user = ($g->user['email_verified'] ?? false) ? User::where('email', $g->getEmail())->first() : null;
        if (!$user) return redirect('/login')->withErrors('No account for this Google email');
        Auth::login($user);
        $r->session()->regenerate();
        return redirect('/');
    }

    public function payments() { return view('payments', ['payments' => Payment::latest()->get(), 'key' => config('services.razorpay.key')]); }

    public function order(CreatePaymentOrderRequest $r, PaymentService $service)
    {
        $service->createOrder($r->validated());
        return back()->with('ok', 'Order created. Click Pay.');
    }

    public function verify(VerifyPaymentRequest $r, PaymentService $service)
    {
        $service->verify($r->validated());
        return redirect()->route('payments')->with('ok', 'Payment verified');
    }
}
