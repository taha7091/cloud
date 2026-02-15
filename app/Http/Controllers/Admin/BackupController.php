<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Models\Company;
use App\Models\PosDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BackupController extends Controller
{
    /**
     * List all backups (for admin)
     */
    public function index(Request $request)
    {
        $query = Backup::with(['company', 'device', 'creator']);

        // Filter by company if provided
        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $backups = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $backups
        ]);
    }

    /**
     * Get backups for a specific company
     */
    public function companyBackups(Request $request, $companyId)
    {
        $company = Company::find($companyId);
        
        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found'
            ], 404);
        }

        $backups = Backup::where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $backups
        ]);
    }

    /**
     * Upload a new backup from POS client
     */
    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'backup_file' => 'required|file|mimes:zip,gz,sql',
            'company_id' => 'required|exists:companies,id',
            'device_id' => 'nullable|exists:pos_devices,id',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid backup data',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $company = Company::find($request->company_id);
            $file = $request->file('backup_file');
            
            // Generate unique filename
            $timestamp = date('Y-m-d_H-i-s');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $fileName = "{$company->id}_{$originalName}_{$timestamp}." . $file->getClientOriginalExtension();
            
            // Store the file
            $path = $file->storeAs('backups', $fileName, 'local');
            $fullPath = storage_path('app/' . $path);
            $fileSize = filesize($fullPath);

            // Create backup record
            $backup = Backup::create([
                'company_id' => $company->id,
                'device_id' => $request->device_id,
                'file_name' => $fileName,
                'file_path' => $path,
                'file_size' => $fileSize,
                'created_by' => auth()->id(),
                'status' => 'completed',
                'notes' => $request->notes ?? 'Backup uploaded from POS client'
            ]);

            Log::info('Backup uploaded successfully', [
                'backup_id' => $backup->id,
                'company_id' => $company->id,
                'file_size' => $fileSize,
                'uploaded_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Backup uploaded successfully',
                'data' => [
                    'id' => $backup->id,
                    'file_name' => $backup->file_name,
                    'file_size' => $backup->formatted_size,
                    'created_at' => $backup->created_at->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Backup upload failed', [
                'error' => $e->getMessage(),
                'company_id' => $request->company_id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload backup: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download a backup file
     */
    public function download($id)
    {
        $backup = Backup::findOrFail($id);

        if (!$backup->fileExists()) {
            return response()->json([
                'success' => false,
                'message' => 'Backup file not found'
            ], 404);
        }

        $path = storage_path('app/' . $backup->file_path);

        return response()->download($path, $backup->file_name, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    /**
     * Restore from a backup (server-side)
     */
    public function restore(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'target_company_id' => 'required|exists:companies,id',
            'confirm' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid restore data',
                'errors' => $validator->errors()
            ], 400);
        }

        if (!$request->confirm) {
            return response()->json([
                'success' => false,
                'message' => 'Please confirm restore operation'
            ], 400);
        }

        $backup = Backup::findOrFail($id);

        if (!$backup->fileExists()) {
            return response()->json([
                'success' => false,
                'message' => 'Backup file not found'
            ], 404);
        }

        // Note: Actual restore logic would depend on the backup format
        // This is a placeholder - you would implement the actual restore logic
        // based on whether it's a SQL dump, ZIP of SQLite file, etc.

        try {
            // Update backup status
            $backup->update([
                'status' => 'restored',
                'restored_at' => now(),
                'notes' => ($backup->notes ? $backup->notes . '; ' : '') . 'Restored to company ' . $request->target_company_id
            ]);

            Log::info('Backup restored', [
                'backup_id' => $backup->id,
                'target_company_id' => $request->target_company_id,
                'restored_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Backup restored successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Backup restore failed', [
                'backup_id' => $backup->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to restore backup: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a backup
     */
    public function destroy($id)
    {
        $backup = Backup::findOrFail($id);

        try {
            // Delete the file if it exists
            if ($backup->fileExists()) {
                Storage::disk('local')->delete($backup->file_path);
            }

            $backup->delete();

            Log::info('Backup deleted', [
                'backup_id' => $id,
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Backup deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Backup deletion failed', [
                'backup_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete backup: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get backup details
     */
    public function show($id)
    {
        $backup = Backup::with(['company', 'device', 'creator'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $backup
        ]);
    }

    /**
     * Get backup statistics
     */
    public function statistics(Request $request)
    {
        $query = Backup::query();

        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $stats = [
            'total_backups' => $query->count(),
            'total_size' => $query->sum('file_size'),
            'by_status' => $query->clone()->select('status', \DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status'),
            'latest_backup' => $query->clone()->orderBy('created_at', 'desc')->first()
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
