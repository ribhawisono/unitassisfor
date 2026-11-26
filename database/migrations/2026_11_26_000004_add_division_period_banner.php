<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
 public function up():void {
 Schema::table('division_period',fn(Blueprint $t)=>$t->string('banner_image')->nullable());
 $period=DB::table('periods')->where('slug','2025-2026')->value('id');
 foreach(['koordinator'=>'koordinator-group.jpg','psdm'=>'psdm-group.JPG','komwira'=>'komwira-group.JPG','pppm'=>'pppm-group.jpg'] as $slug=>$file) {
 $division=DB::table('divisions')->where('slug',$slug)->value('id');
 if($period && $division) DB::table('division_period')->where('period_id',$period)->where('division_id',$division)->update(['banner_image'=>'images/divisi/2025/'.$file]);
 }
 }
 public function down():void { Schema::table('division_period',fn(Blueprint $t)=>$t->dropColumn('banner_image')); }
};
