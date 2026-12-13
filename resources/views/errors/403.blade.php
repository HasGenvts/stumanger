@extends('errors.layout')

@section('code', '403')
@section('title', '没有访问该页面的权限')
@section('message', '当前账号的角色不允许打开这个页面。如果你认为这是误判，请退出后换用管理员或对应角色账号登录。')
