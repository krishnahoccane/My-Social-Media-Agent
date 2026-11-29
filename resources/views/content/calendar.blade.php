@extends('layouts.app')

@section('title', 'Content Calendar')

@section('content')
@livewire('content.content-calendar', ['initialView' => $initialView])
@endsection
