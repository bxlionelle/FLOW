<?php
// app/Http/Controllers/ProjectController.php
namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\AuditTrail;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * Get all projects based on user role
     * 
     * GET /api/projects
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Project::with(['teamHead', 'client', 'tasks']);

        // Filter based on role
        if ($user->isTeamHead()) {
            $query->where('team_head_id', $user->id);
        } elseif ($user->isClient()) {
            $query->where('client_id', $user->id);
        } elseif ($user->isTeamMember()) {
            // Show projects where user has assigned tasks
            $query->whereHas('tasks', function ($q) use ($user) {
                $q->where('assigned_to', $user->id);
            });
        }
        // Admin sees all projects

        $projects = $query->get();

        return response()->json($projects);
    }

    /**
     * Create new project (Admin & Team Head)
     * 
     * POST /api/projects
     * Body: {
     *   "name": "Website Redesign",
     *   "description": "Complete website overhaul",
     *   "team_head_id": 2,
     *   "client_id": 5,
     *   "start_date": "2024-01-01",
     *   "end_date": "2024-06-30"
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'team_head_id' => 'required|exists:users,id',
            'client_id' => 'nullable|exists:users,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'sometimes|in:planning,in_progress,completed,archived',
        ]);

        $project = Project::create($request->all());

        // Log the creation
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'project_created',
            'model' => 'Project',
            'model_id' => $project->id,
            'new_values' => $project->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project->load(['teamHead', 'client'])
        ], 201);
    }

    /**
     * Get specific project with tasks
     * 
     * GET /api/projects/{id}
     */
    public function show($id)
    {
        $project = Project::with([
            'teamHead',
            'client',
            'tasks.assignedUser',
            'tasks.attachments',
            'expenses.submitter'
        ])->findOrFail($id);

        return response()->json($project);
    }

    /**
     * Update project (Admin & Team Head)
     * 
     * PUT /api/projects/{id}
     */
    public function update(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'team_head_id' => 'sometimes|exists:users,id',
            'client_id' => 'nullable|exists:users,id',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'status' => 'sometimes|in:planning,in_progress,completed,archived',
        ]);

        $oldValues = $project->toArray();
        $project->update($request->all());

        // Log the update
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'project_updated',
            'model' => 'Project',
            'model_id' => $project->id,
            'old_values' => $oldValues,
            'new_values' => $project->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project->load(['teamHead', 'client'])
        ]);
    }

    /**
     * Delete project (Admin & Team Head)
     * 
     * DELETE /api/projects/{id}
     */
    public function destroy(Request $request, $id)
    {
        $project = Project::findOrFail($id);
        
        // Log the deletion
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'project_deleted',
            'model' => 'Project',
            'model_id' => $project->id,
            'old_values' => $project->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully'
        ]);
    }

    /**
     * Get Gantt chart data for project
     * 
     * GET /api/projects/{id}/gantt
     */
    public function ganttData($id)
    {
        $project = Project::with('tasks.assignedUser')->findOrFail($id);

        // Format data for DHTMLX Gantt
        $tasks = $project->tasks->map(function ($task) {
            return [
                'id' => $task->id,
                'text' => $task->name,
                'start_date' => $task->start_date->format('Y-m-d'),
                'duration' => $task->duration,
                'progress' => $task->progress / 100,
                'assigned_to' => $task->assignedUser ? $task->assignedUser->name : 'Unassigned',
                'status' => $task->status,
            ];
        });

        return response()->json([
            'data' => $tasks
        ]);
    }

    /**
     * Get project statistics
     * 
     * GET /api/projects/{id}/stats
     */
    public function statistics($id)
    {
        $project = Project::with('tasks')->findOrFail($id);

        $stats = [
            'total_tasks' => $project->tasks->count(),
            'completed_tasks' => $project->tasks->where('status', 'completed')->count(),
            'in_progress_tasks' => $project->tasks->where('status', 'in_progress')->count(),
            'open_tasks' => $project->tasks->where('status', 'open')->count(),
            'overdue_tasks' => $project->tasks->where('due_date', '<', now())->where('status', '!=', 'completed')->count(),
            'completion_percentage' => $project->tasks->count() > 0 
                ? round(($project->tasks->where('status', 'completed')->count() / $project->tasks->count()) * 100, 2)
                : 0,
        ];

        return response()->json($stats);
    }
}