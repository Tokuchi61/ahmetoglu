@extends('errors.layout')
@section('code', isset($exception) ? (string) $exception->getStatusCode() : '500')
@section('title', 'Sunucu hatası')
@section('description', 'İsteğiniz tamamlanamadı. Lütfen daha sonra yeniden deneyin.')
