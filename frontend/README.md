frontend/
├── src/
│   ├── app/
│   │   ├── core/
│   │   │   ├── guards/
│   │   │   │   ├── auth.guard.ts
│   │   │   │   └── role.guard.ts
│   │   │   ├── interceptors/
│   │   │   │   └── auth.interceptor.ts
│   │   │   ├── models/
│   │   │   │   ├── user.model.ts
│   │   │   │   ├── project.model.ts
│   │   │   │   ├── task.model.ts
│   │   │   │   └── expense.model.ts
│   │   │   └── services/
│   │   │       ├── auth.service.ts
│   │   │       ├── user.service.ts
│   │   │       ├── project.service.ts
│   │   │       ├── task.service.ts
│   │   │       └── expense.service.ts
│   │   ├── features/
│   │   │   ├── auth/
│   │   │   │   ├── login/
│   │   │   │   │   ├── login.component.ts
│   │   │   │   │   ├── login.component.html
│   │   │   │   │   └── login.component.css
│   │   │   │   └── change-password/
│   │   │   │       ├── change-password.component.ts
│   │   │   │       ├── change-password.component.html
│   │   │   │       └── change-password.component.css
│   │   │   ├── admin/
│   │   │   │   ├── user-management/
│   │   │   │   │   ├── user-list/
│   │   │   │   │   ├── user-form/
│   │   │   │   │   └── audit-trail/
│   │   │   │   └── admin-dashboard/
│   │   │   ├── team-head/
│   │   │   │   ├── th-dashboard/
│   │   │   │   ├── project-management/
│   │   │   │   └── team-management/
│   │   │   ├── team-member/
│   │   │   │   ├── tm-dashboard/
│   │   │   │   └── my-tasks/
│   │   │   ├── client/
│   │   │   │   └── client-dashboard/
│   │   │   └── shared/
│   │   │       ├── profile/
│   │   │       ├── projects/
│   │   │       ├── tasks/
│   │   │       └── expenses/
│   │   ├── shared/
│   │   │   ├── components/
│   │   │   │   ├── navbar/
│   │   │   │   ├── sidebar/
│   │   │   │   └── loading/
│   │   │   └── pipes/
│   │   ├── app.component.ts
│   │   ├── app.component.html
│   │   ├── app.config.ts
│   │   └── app.routes.ts
│   ├── environments/ 
│   │   ├── environment.ts //
│   │   └── environment.development.ts //
│   └── styles.css
