<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
|
| Each page is a full-page Livewire component (resources/views/pages/site)
| rendered inside the `layouts::site` layout and linked with wire:navigate.
|
*/

Route::livewire('/', 'pages::site.home')->name('home');
Route::livewire('about', 'pages::site.about')->name('about');
Route::livewire('services', 'pages::site.services')->name('services');
Route::livewire('portfolio', 'pages::site.portfolio')->name('portfolio');
Route::livewire('live', 'pages::site.live')->name('live');
Route::livewire('contact', 'pages::site.contact')->name('contact');
Route::livewire('donate', 'pages::site.donate')->name('donate');
Route::livewire('faqs', 'pages::site.faqs')->name('faqs');

Route::livewire('privacy', 'pages::site.legal')->defaults('document', 'privacy')->name('legal.privacy');
Route::livewire('terms', 'pages::site.legal')->defaults('document', 'terms')->name('legal.terms');
Route::livewire('booking-policy', 'pages::site.legal')->defaults('document', 'booking')->name('legal.booking');

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
