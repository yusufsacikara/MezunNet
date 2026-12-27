<?php
session_start();
require_once __DIR__ . '/../language.php';

if (($_SESSION['user_role'] ?? '') !== 'mentor') {
    header('Location: ../login.php');
    exit;
}

$en = ($currentLang ?? 'tr') === 'en';
$panelTitle = $en ? 'Mentor Panel' : 'Mentor Paneli';
$cards = [
    ['../requests.php', $en ? 'Incoming Requests' : 'Gelen Talepler', $en ? 'Accept or decline requests.' : 'Talepleri kabul et veya reddet.'],
    ['../events.php', $en ? 'Events' : 'Etkinlikler', $en ? 'See upcoming alumni events.' : 'Yaklaşan mezun etkinliklerini gör.'],
    ['../profile.php', $en ? 'My Profile' : 'Profilim', $en ? 'Keep your career details up to date.' : 'Kariyer bilgilerini güncel tut.'],
];
require __DIR__ . '/../includes/panel.php';
