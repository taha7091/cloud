<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyChangeRequest;

class CustomerSupportPageController extends Controller
{
    private function checkPermission(string $permission): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isMasterAdmin() || $user->hasSupportPermission($permission)), 403);
    }

    public function companies()
    {
        $this->checkPermission('companies');
        $companies = Company::with(['brands', 'branches.posDevices', 'users'])->paginate(15);
        return view('admin.companies.index', compact('companies'));
    }

    public function brands()
    {
        $this->checkPermission('brands');
        $brands = Brand::with(['company', 'branches', 'users'])->paginate(15);
        $companies = Company::all();
        return view('admin.brands.index', compact('brands', 'companies'));
    }

    public function branches()
    {
        $this->checkPermission('branches');
        $branches = Branch::with(['company', 'brand', 'posDevices', 'users'])->paginate(15);
        $companies = Company::all();
        return view('admin.branches.index', compact('branches', 'companies'));
    }

    public function macManagement()
    {
        $this->checkPermission('mac_management');
        return view('admin.mac-management.index');
    }

    public function changeRequests()
    {
        $this->checkPermission('change_requests');
        $changeRequests = CompanyChangeRequest::with(['company', 'requester', 'reviewer'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return view('admin.company-change-requests.index', compact('changeRequests'));
    }

    public function settings()
    {
        $this->checkPermission('settings');
        $currentTheme = session('theme', 'light');
        $isMasterAdmin = false;
        $isAdmin = false;
        return view('admin.settings.index', compact('currentTheme', 'isMasterAdmin', 'isAdmin'));
    }
}

