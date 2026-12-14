<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
return new class extends Migration {
 public function up(): void {
  Schema::table('colaboradores', function(Blueprint $t){$t->foreignId('usuario_id')->nullable()->unique()->constrained('users')->nullOnDelete();});
  foreach(DB::table('colaboradores')->whereNull('deleted_at')->get() as $c){
   if(!filter_var($c->correo,FILTER_VALIDATE_EMAIL)||!str_ends_with(strtolower($c->correo),'@itcha.edu.sv')) continue;
   $u=DB::table('users')->where('email',$c->correo)->first();
   $id=$u?->id ?? DB::table('users')->insertGetId(['name'=>trim($c->nombre.' '.$c->apellidos),'email'=>$c->correo,'password'=>Hash::make(Str::random(48)),'rol'=>'usuario','activo'=>$c->activo,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('colaboradores')->where('id',$c->id)->update(['usuario_id'=>$id]);
  }
 }
 public function down(): void {Schema::table('colaboradores',function(Blueprint $t){$t->dropConstrainedForeignId('usuario_id');});}
};