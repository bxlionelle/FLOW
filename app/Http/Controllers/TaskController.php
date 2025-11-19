<?php
// app/Http/Controllers/TaskController.php
namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    /**
     * Get all tasks (filtered by role)
     * 
     * GET /api/tasks
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Task::with(['project', 'assignedUser', 'assignedByUser', 'attachments']);

        // Filter based on role
        if ($user->isTeamMember()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isTeamHead()) {
            // Show tasks in projects they manage
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('team_head_id', $user->id);
            });
        }
        // Admin and Client see all tasks (clients filtered by project access)

        $tasks = $query->get();
        return response()->json($tasks);
    }

    /**
     * Create new task (Admin & Team Head)
     * 
     * POST /api/tasks
     * Body: {
     *   "project_id": 1,
     *   "name": "Design homepage",
     *   "description": "Create mockups",
     *   "assigned_to": 3,
     *   "start_date": "2024-01-01",
     *   "due_date": "2024-01-15",
     *   "duration": 14
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'start_date' => 'required|date',
            'due_date' => 'required|date|after:start_date',
            'duration' => 'required|integer|min:1',
            'status' => 'sometimes|in:open,in_progress,completed,revision_needed',
        ]);

        $task = Task::create([
            'project_id' => $request->project_id,
            'name' => $request->name,
            'description' => $request->description,
            'assigned_to' => $request->assigned_to,
            'assigned_by' => $request->user()->id,
            'start_date' => $request->start_date,
            'due_date' => $request->due_date,
            'duration' => $request->duration,
            'status' => $request->status ?? 'open',
        ]);

        // Log the creation
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'task_created',
            'model' => 'Task',
            'model_id' => $task->id,
            'new_values' => $task->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task->load(['project', 'assignedUser'])
        ], 201);
    }

    /**
     * Get specific task
     * 
     * GET /api/tasks/{id}
     */
    public function show($id)
    {
        $task = Task::with(['project', 'assignedUser', 'assignedByUser', 'attachments.uploader'])
            ->findOrFail($id);

        return response()->json($task);
    }

    /**
     * Update task
     * 
     * PUT /api/tasks/{id}
     */
    public function update(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'start_date' => 'sometimes|date',
            'due_date' => 'sometimes|date',
            'duration' => 'sometimes|integer|min:1',
            'status' => 'sometimes|in:open,in_progress,completed,revision_needed',
            'progress' => 'sometimes|integer|min:0|max:100',
        ]);

        $oldValues = $task->toArray();
        $task->update($request->all());

        // Log the update
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'task_updated',
            'model' => 'Task',
            'model_id' => $task->id,
            'old_values' => $oldValues,
            'new_values' => $task->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Task updated successfully',
            'task' => $task->load(['project', 'assignedUser'])
        ]);
    }

    /**
     * Update task status (Team Member can update their own tasks)
     * 
     * PATCH /api/tasks/{id}/status
     * Body: { "status": "in_progress", "progress": 50 }
     */
    public function updateStatus(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        $request->validate([
            'status' => 'required|in:open,in_progress,completed,revision_needed',
            'progress' => 'sometimes|integer|min:0|max:100',
        ]);

        $oldStatus = $task->status;
        $task->status = $request->status;
        
        if ($request->has('progress')) {
            $task->progress = $request->progress;
        }

        // Auto-set progress to 100 when completed
        if ($request->status === 'completed') {
            $task->progress = 100;
        }

        $task->save();

        // Log the status update
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'task_status_updated',
            'model' => 'Task',
            'model_id' => $task->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $task->status, 'progress' => $task->progress],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Task status updated successfully',
            'task' => $task
        ]);
    }

    /**
     * Upload task attachment
     * 
     * POST /api/tasks/{id}/attachments
     * Body: FormData with 'file' field
     */
    public function uploadAttachment(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('task_attachments', $fileName, 'public');

        $attachment = TaskAttachment::create([
            'task_id' => $task->id,
            'uploaded_by' => $request->user()->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);

        // Log the upload
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'attachment_uploaded',
            'model' => 'TaskAttachment',
            'model_id' => $attachment->id,
            'new_values' => ['task_id' => $task->id, 'file_name' => $fileName],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'File uploaded successfully',
            'attachment' => $attachment
        ], 201);
    }

    /**
     * Delete task (Admin & Team Head)
     * 
     * DELETE /api/tasks/{id}
     */
    public function destroy(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        // Log the deletion
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'task_deleted',
            'model' => 'Task',
            'model_id' => $task->id,
            'old_values' => $task->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully'
        ]);
    }

    /**
     * Approve task (Team Head)
     * 
     * POST /api/tasks/{id}/approve
     */
    public function approve(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $task->status = 'completed';
        $task->progress = 100;
        $task->save();

        // Log the approval
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'task_approved',
            'model' => 'Task',
            'model_id' => $task->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Task approved successfully',
            'task' => $task
        ]);
    }

    /**
     * Request revision (Team Head)
     * 
     * POST /api/tasks/{id}/request-revision
     * Body: { "notes": "Please update the color scheme" }
     */
    public function requestRevision(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        
        $request->validate([
            'notes' => 'required|string',
        ]);

        $task->status = 'revision_needed';
        $task->save();

        // Log the revision request
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'revision_requested',
            'model' => 'Task',
            'model_id' => $task->id,
            'new_values' => ['notes' => $request->notes],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Revision requested successfully',
            'task' => $task
        ]);
    }
}