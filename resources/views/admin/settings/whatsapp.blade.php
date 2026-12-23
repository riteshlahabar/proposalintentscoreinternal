@extends('admin.layouts.app')
@section('title','WhatsApp Scan QR')
@section('page_title','WhatsApp Scan QR')
@section('page_subtitle','Connect the WhatsApp number that sends booking messages.')
@section('content')
@include('admin.settings.whatsapp-connection')
@include('admin.settings.whatsapp-messages')
@endsection
