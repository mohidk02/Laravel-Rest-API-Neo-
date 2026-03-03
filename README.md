# Neo API

A Laravel API scaffolding framework with CRUD, search, actions, and auto-documentation.

## Installation

```bash
composer require neoapi/laravel-neo-api
```

## Quick Start

### 1. Publish Core Files

```bash
php artisan vendor:publish --tag=neo-api-core
```

This publishes the base classes to your `app` directory:
- `NeoController`
- `NeoService`
- `NeoValidator`
- `NeoAction`
- `NeoRoutes`
- Search Pipes

### 2. Scaffold a New API

```bash
php artisan make:neo-controller --model=Task --api-version=1
```

This creates:
- `app/Http/Controllers/V1/TasksController.php`
- `app/Http/Services/V1/TaskService.php`
- `app/Http/Validators/V1/TaskValidator.php`
- `app/Http/Resources/V1/TaskResource.php`
- `routes/v1/api.php` (if not exists)
- `tests/Feature/V1/TasksControllerTest.php`

### 3. Create Actions

```bash
php artisan make:neo-action SendEmail --api-version=1
```

Register in your controller:

```php
protected function actions(): array
{
    return [
        'send-email' => \App\Actions\V1\SendEmail::class,
    ];
}
```

## Features

### CRUD Operations
- `GET /api/v1/{table}` - List all
- `GET /api/v1/{table}/{id}` - Get one
- `POST /api/v1/{table}` - Create
- `PUT /api/v1/{table}/{id}` - Update
- `DELETE /api/v1/{table}/{id}` - Delete

### Search API
```json
POST /api/v1/{table}/search
{
    "select": ["id", "name", "status"],
    "include": ["contacts", "projects"],
    "filters": [
        {"field": "status", "operator": "in", "value": ["active", "pending"]},
        {"field": "created_at", "operator": ">=", "value": "2024-01-01"}
    ],
    "sort": [{"field": "created_at", "direction": "desc"}],
    "scopes": ["active"],
    "per_page": 25
}
```

### Filter Operators
- `=`, `!=`, `<`, `>`, `<=`, `>=`
- `like`, `ilike` (case-insensitive)
- `in`, `not in` (array values)
- `between` (2-element array)
- `is null`, `is not null`

### Relations
```json
{
    "name": "New Client",
    "relations": [
        {
            "name": "contacts",
            "operation": "create",
            "attributes": {"name": "John", "email": "john@example.com"}
        },
        {
            "name": "tags",
            "operation": "attach",
            "ids": [1, 2, 3],
            "pivot": {"role": "primary"}
        }
    ]
}
```

Supported operations: `attach`, `detach`, `sync`, `toggle`, `create`, `update`

### Hooks

Override in your controller:
```php
protected function beforeStore(Request $request, array &$validated, array &$relations): void {}
protected function afterStore(Request $request, $model, array $relations): void {}
protected function beforeUpdate(Request $request, $model, array &$validated, array &$relations): void {}
protected function afterUpdate(Request $request, $model, array $relations): void {}
protected function beforeDestroy($model): void {}
protected function afterDestroy($model): void {}
```

### Custom Validation Messages

```php
// In your validator
public function storeMessages(): array
{
    return [
        'email.required' => 'Email is mandatory for new clients.',
        'name.max' => 'Name cannot exceed 255 characters.',
    ];
}
```

### Documentation

Access auto-generated documentation at `/documentation`.

## Configuration

Publish config:

```bash
php artisan vendor:publish --tag=neo-api-config
```

Options in `config/neo-api.php`:
- `documentation.enabled` - Enable/disable docs route
- `documentation.route` - Documentation URL path
- `default_version` - Default API version
- `route_middleware` - Middleware for API routes

## Customizing Stubs

```bash
php artisan vendor:publish --tag=neo-api-stubs
```

Stubs are published to your `stubs/` directory for customization.

## License

MIT
