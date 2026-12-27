<?php
session_start();
require_once __DIR__ . '/../language.php';

if (($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit;
}

$en = ($currentLang ?? 'tr') === 'en';
$panelTitle = $en ? 'Student Panel' : 'Öğrenci Paneli';
$cards = [
    ['../mentors.php', $en ? 'Find Mentors' : 'Mentorları Keşfet', $en ? 'Search by department or company.' : 'Bölüm veya şirkete göre ara.'],
    ['../requests.php', $en ? 'My Requests' : 'Taleplerim', $en ? 'Track your mentorship requests.' : 'Mentorluk taleplerini takip et.'],
    ['../events.php', $en ? 'Events' : 'Etkinlikler', $en ? 'See upcoming alumni events.' : 'Yaklaşan mezun etkinliklerini gör.'],
    ['../profile.php', $en ? 'My Profile' : 'Profilim', $en ? 'Keep your career details up to date.' : 'Kariyer bilgilerini güncel tut.'],
];
require __DIR__ . '/../includes/panel.php';
