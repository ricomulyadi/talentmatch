// Tambahkan import di bagian atas routes/web.php:
// use App\Http\Controllers\MessagingController;

// Tambahkan di dalam Route::middleware('auth')->group(function () { ... })
Route::prefix('messages')->name('messages.')->group(function () {
    Route::get('/conversations', [MessagingController::class, 'conversations'])->name('conversations');
    Route::post('/with/{partner}', [MessagingController::class, 'start'])->whereNumber('partner')->name('start');
    Route::get('/conversations/{conversation}', [MessagingController::class, 'show'])->whereNumber('conversation')->name('show');
    Route::post('/conversations/{conversation}', [MessagingController::class, 'send'])->whereNumber('conversation')->name('send');
});
