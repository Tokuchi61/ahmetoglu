@extends('errors.layout')
@section('code', isset($exception) ? (string) $exception->getStatusCode() : '400')
@section('title', 'İstek tamamlanamadı')
@section('description', 'Bağlantıyı veya gönderdiğiniz bilgileri kontrol edin.')
