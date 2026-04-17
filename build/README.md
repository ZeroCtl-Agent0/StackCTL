# StackCTL Framework

A lightweight, developer-first PHP framework built for clarity, speed, and real-world applications.

StackCTL gives you structure without forcing complexity. No bloated abstractions, no build pipelines, and no hidden behavior.

---

## ✨ Philosophy

* Minimalism over abstraction
* One route → one controller → one view
* No hidden magic
* No required frontend build tools
* Fast to learn, faster to build

If you already understand PHP, you already understand most of StackCTL.

---

## 🚀 Installation

```bash
git clone https://github.com/ZeroCtl-Agent0/StackCTL
cd StackCTL
composer install
```

---

## ⚙️ Basic Setup

### 1. Configure your application

Edit the following files:

```
/config/app.php
/config/database.php
/config/auth.php
/config/mail.php
```

---

### 2. (Optional) Local overrides

You can create:

```
/config/local.php
```

This allows environment-specific overrides without modifying core config files.

---

### 3. Web Server Setup

Point your web server document root to:

```
/public
```

This ensures all sensitive configuration remains protected.

---

## ⚡ Quick Example

### Route

```php
$router->get('/dashboard', 'DashboardController@index')
       ->middleware('auth');
```

---

### Controller

```php
class DashboardController extends BaseController
{
    public function index()
    {
        return $this->view('app.dashboard');
    }
}
```

---

### View

```php
<h1 class="text-2xl font-bold">Dashboard</h1>
```

---

## 🧱 Core Features

### Routing

* GET / POST support
* Controller-based routing
* Route-level middleware
* Grouped middleware
* Nested middleware support

---

### Controllers

* Simple, predictable structure
* Shared BaseController
* No unnecessary abstraction layers

---

### Views

* Dot notation (`app.dashboard`)
* Layout system:

    * `layouts/base.php`
    * `layouts/public.php`
    * `layouts/app.php`
* Partial support

---

### Authentication

* Login / Register / Password Reset
* Session-based authentication

Helper functions:

```php
auth(); // session snapshot
user(); // database-backed user
```

---

### Validation

* Centralized validation system

Supported rules:

* required
* min:x
* confirmed

---

### Middleware

```php
$router->middleware('auth', function () {
    if (!auth()) {
        redirect('/login');
        exit;
    }
});
```

```php
$router->group('auth', function ($router) {
    // protected routes
});
```

---

## 🎨 UI System

StackCTL includes a lightweight UI layer using Tailwind (CDN-based).

### Components

* Buttons: `.btn`, `.btn-primary`, `.btn-danger`
* Inputs: `.input`, `.input-error`
* Cards, alerts, labels

---

### Layout Helpers

```html
<div class="row row-2"></div>
<div class="row row-3"></div>
<div class="row row-auto"></div>
```

---

### Theme System

* Light / Dark / System modes
* Stored in localStorage
* Dynamic UI state

---

## 🔐 Security

Sensitive configuration is isolated:

```
/config/
```

* Credentials are not committed
* Supports environment overrides via `local.php`

---

## 📦 Project Status

* Core framework complete
* Authentication system complete
* Middleware system complete
* UI system in place
* Ready for real-world use

---

## 🛣️ Roadmap

* Flash messaging system
* Role / permission middleware
* PHP-side UI helpers
* Expanded documentation

---

## 🧠 Final Thought

StackCTL is built for developers who want:

* control
* simplicity
* and to move fast without fighting their tools

---

## 📄 License

MIT License
