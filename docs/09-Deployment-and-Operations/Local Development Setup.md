# FINEX Local Development Setup

After cloning the repository, copy `.env.example` to `.env`. The template enables the local-only Quick Login selector through `FINEX_DEV_QUICK_LOGIN=true`; the route is still guarded by `APP_ENV=local` and is unavailable outside local development.

Initialize the repeatable organization, roles, permissions, workflows and catalogs:

```powershell
php artisan migrate
php artisan db:seed --class=LocalDevelopmentSeeder
php artisan optimize:clear
```

Open the login page and select **Quick Login by Role (Dev)**. The selector creates a synthetic `dev.<role-slug>@finex.local` account on first use and assigns the selected official role. No real employee password is stored in the repository. The optional `SyntheticDemoDataSeeder` remains separate and is not run by the local baseline seeder.
