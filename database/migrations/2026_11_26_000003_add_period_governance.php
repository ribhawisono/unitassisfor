<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};
return new class extends Migration {
 public function up(): void {
  Schema::table('periods', function(Blueprint $t) { $t->string('name')->nullable(); $t->string('cabinet_name')->nullable(); $t->string('status')->default('demisioner'); $t->text('description')->nullable(); $t->boolean('is_published')->default(true); });
  DB::table('periods')->update(['name'=>DB::raw('label')]);
  $active=DB::table('periods')->where('is_active',true)->orderByDesc('id')->value('id');
  DB::table('periods')->update(['is_active'=>false]);
  if($active) DB::table('periods')->where('id',$active)->update(['status'=>'active','is_active'=>true]);
 }
 public function down(): void { Schema::table('periods',fn(Blueprint $t)=>$t->dropColumn(['name','cabinet_name','status','description','is_published'])); }
};
