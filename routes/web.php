    <?php

    use App\Http\Controllers\MessagingController;
    use App\Http\Controllers\Recruiter\ExploreTalentController;
    use App\Http\Controllers\ApplicationController;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\AuthController;
    use App\Http\Controllers\TalentProfileController;
    use App\Http\Controllers\Talent\SmartMatchController;
    use App\Http\Controllers\Talent\CompanyConnectionController;
    use App\Http\Controllers\Talent\OverviewController;
    use App\Http\Controllers\Recruiter\JobPostingController;
    use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminSettingsController;
    /*
    |--------------------------------------------------------------------------
    | PUBLIC ROUTES
    |--------------------------------------------------------------------------
    */

    Route::get('/', function () {
        return view('app');
    })->name('home');

    // Login
    Route::get('/login', function () {
        return view('login');
    })->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    // Register
    Route::get('/register', function () {
        return view('register');
    })->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');


    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED ROUTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')->group(function () {
        // Notifications
        Route::get('/notifications', [
            NotificationController::class,
            'index'
        ]);

        Route::patch('/notifications/{id}/read', [
            NotificationController::class,
            'markAsRead'
        ]);

        Route::patch('/notifications/read-all', [
            NotificationController::class,
            'markAllAsRead'
        ]);
        // Logout
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');
        Route::get('/messages/conversations', [MessagingController::class, 'conversations']);
        Route::get('/messages/conversations/{id}', [MessagingController::class, 'show']);
        Route::post('/messages/with/{partner}', [MessagingController::class, 'start']);
        Route::post('/messages/conversations/{id}/send', [MessagingController::class, 'send']);

        /*
        |--------------------------------------------------------------------------
        | TALENT ROUTES
        |--------------------------------------------------------------------------
        */

        Route::middleware('role:talent')
            ->prefix('talent')
            ->name('talent.')
            ->group(function () {

                // Dashboard
                Route::get('/dashboard', function () {
                    return view('dashboard');
                })->name('dashboard');

                // Profile
                Route::get('/profile', [TalentProfileController::class, 'show'])
                    ->name('profile.show');

                Route::put('/profile', [TalentProfileController::class, 'update'])
                    ->name('profile.update');

                // Smart Match
                Route::get('/smart-match', [SmartMatchController::class, 'index'])
                    ->name('smart-match.index');

                // Company Connection
                Route::post('/companies/{company}/connect', [CompanyConnectionController::class, 'store'])
                    ->name('companies.connect');

                Route::delete('/companies/{company}/connect', [CompanyConnectionController::class, 'destroy'])
                    ->name('companies.disconnect');
                // Connection Requests from Recruiters
                Route::get('/connection-requests', [
                    ExploreTalentController::class,
                    'connectionRequests'
                ])->name('connection-requests.index');

                Route::post('/connection-requests/{connection}/accept', [
                    ExploreTalentController::class,
                    'acceptConnection'
                ])->whereNumber('connection')
                ->name('connection-requests.accept');

                Route::post('/connection-requests/{connection}/reject', [
                    ExploreTalentController::class,
                    'rejectConnection'
                ])->whereNumber('connection')
                ->name('connection-requests.reject');

                Route::get('/overview', [OverviewController::class, 'index'])
                    ->name('overview');

                // Job Opportunities
                Route::get('/opportunities', [ApplicationController::class, 'opportunities'])
                    ->name('opportunities.index');

                // Apply Job
                Route::post('/jobs/{job}/apply', [ApplicationController::class, 'apply'])
                    ->whereNumber('job')
                    ->name('jobs.apply');

                // My Applications
                Route::get('/applications', [ApplicationController::class, 'myApplications'])
                    ->name('applications.index');

                // Download CV Talent
                Route::get('/applications/{application}/resume', [
                    ApplicationController::class,
                    'downloadTalentResume'
                ])
                    ->whereNumber('application')
                    ->name('applications.resume');
            });


        /*
        |--------------------------------------------------------------------------
        | RECRUITER ROUTES
        |--------------------------------------------------------------------------
        */

        /*
    |--------------------------------------------------------------------------
    | RECRUITER ROUTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:company')
        ->prefix('recruiter')
        ->name('recruiter.')
        ->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard');
            })->name('dashboard');

        Route::get('/overview', [OverviewController::class, 'index'])
            ->name('overview');

        Route::post('/skills', [JobPostingController::class, 'storeSkill'])
        ->name('skills.store');
        
        Route::resource('/jobs', JobPostingController::class)
            ->except(['create', 'edit']);

        Route::patch('/jobs/{job}/status', [JobPostingController::class, 'updateStatus'])
            ->whereNumber('job')
            ->name('jobs.update-status');

        Route::get('/skills', [JobPostingController::class, 'availableSkills'])
            ->name('skills.index');
            Route::get('/smart-match', [SmartMatchController::class, 'index'])
                ->name('smart-match.index');

            // Recruiter Dashboard
            Route::get('/dashboard', function () {
                return view('dashboard');
            })->name('dashboard');

            // Explore Talent
            Route::get('/explore-talents', [ExploreTalentController::class, 'index'])
                ->name('explore-talents.index');

            Route::get('/explore-talents/{talent}', [ExploreTalentController::class, 'show'])
                ->whereNumber('talent')
                ->name('explore-talents.show');

            Route::post('/explore-talents/{talent}/connect', [ExploreTalentController::class, 'connect'])
                ->whereNumber('talent')
                ->name('explore-talents.connect');

            Route::delete('/explore-talents/{talent}/connect', [ExploreTalentController::class, 'disconnect'])
                ->whereNumber('talent')
                ->name('explore-talents.disconnect');
            
            // Application Management
            Route::get('/applications', [ApplicationController::class, 'companyApplications'])
                ->name('applications.index');

            Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])
                ->whereNumber('application')
                ->name('applications.update-status');
            
            // Application Management
            Route::get('/applications', [ApplicationController::class, 'companyApplications'])
                ->name('applications.index');

            Route::patch('/applications/{application}/status', [
                ApplicationController::class,
                'updateStatus'
            ])
                ->whereNumber('application')
                ->name('applications.update-status');

            // Download CV pelamar
            Route::get('/applications/{application}/resume', [
                ApplicationController::class,
                'downloadCompanyResume'
            ])
                ->whereNumber('application')
                ->name('applications.resume');


        });


        /*
        |--------------------------------------------------------------------------
        | ADMIN ROUTES
        |--------------------------------------------------------------------------
        */

        Route::middleware('role:admin')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {

                // Dashboard
                Route::get('/dashboard', function () {
                    return view('dashboard');
                })->name('dashboard');

                // Admin data endpoints used by the Vue AdminDashboard
                Route::get('/overview', [AdminDashboardController::class, 'overview'])
                    ->name('overview');

                Route::get('/users', [AdminDashboardController::class, 'users'])
                    ->name('users.index');

                Route::get('/companies', [AdminDashboardController::class, 'companies'])
                    ->name('companies.index');

                Route::get('/jobs', [AdminDashboardController::class, 'jobs'])
                    ->name('jobs.index');

                Route::patch('/jobs/{job}/status', [AdminDashboardController::class, 'updateJobStatus'])
                    ->whereNumber('job')
                    ->name('jobs.update-status');

                Route::get('/applications', [AdminDashboardController::class, 'applications'])
                    ->name('applications.index');

                Route::put('/settings/profile', [AdminSettingsController::class, 'updateProfile'])
                    ->name('settings.profile');

                Route::put('/settings/password', [AdminSettingsController::class, 'updatePassword'])
                    ->name('settings.password');

            });

    });

