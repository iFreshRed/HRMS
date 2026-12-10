# Icons

Simple outline icons (24x24, 1.8px stroke), drawn for this project, so you can use them freely.

Files: dashboard, employees, attendance, leave, departments, payroll, reports, edit, delete, plus, search, logout.

## How to use in Blade

Inline (best, the icon takes the text color through `currentColor`):

```blade
{!! file_get_contents(public_path('assets/icons/employees.svg')) !!}
```

As an image (the icon will be black and can't change color):

```blade
<img src="{{ asset('assets/icons/employees.svg') }}" alt="" width="20" height="20">
```

The sidebar in `layouts/app.blade.php` currently draws these icons through `partials/icon.blade.php`. You can keep that, or swap to the files above.

## Need more icons?
Free sets in the same style:
- Lucide: https://lucide.dev
- Feather: https://feathericons.com
- Heroicons: https://heroicons.com

Download the SVG, drop it in this folder and use it the same way.
