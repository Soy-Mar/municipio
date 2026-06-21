<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AreaMunicipal;
use App\Models\Documento;
use App\Models\Evento;
use App\Models\Noticia;
use App\Models\Persona;
use App\Models\Tramite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    // GET /api/areas
    public function areas()
    {
        return AreaMunicipal::where('activo', true)->orderBy('nombre')->get();
    }

    // GET /api/tramites?area_id=
    public function tramites(Request $request)
    {
        $q = Tramite::with(['area', 'requisitos'])->where('activo', true);
        if ($request->filled('area_id')) {
            $q->where('area_id', $request->area_id);
        }
        return $q->orderBy('nombre')->get();
    }

    public function tramite($id)
    {
        return Tramite::with(['area', 'requisitos'])->findOrFail($id);
    }

    // GET /api/noticias
    public function noticias()
    {
        return Noticia::vigentes()->with('area')->orderByDesc('fecha')->get();
    }

    public function noticia($id)
    {
        return Noticia::with('area')->findOrFail($id);
    }

    // GET /api/eventos
    public function eventos()
    {
        return Evento::where('activo', true)->with('area')->orderBy('fecha_inicio_evento')->get();
    }

    public function evento($id)
    {
        return Evento::with(['area', 'registros.persona', 'registros.documentos'])->findOrFail($id);
    }

    // POST /api/eventos/{id}/registrar  (público, ciudadano sube documentos)
    public function registrarEnEvento(Request $request, $id)
    {
        $evento = Evento::findOrFail($id);

        $data = $request->validate([
            'persona.nombre' => 'required|string|max:120',
            'persona.apellido_paterno' => 'nullable|string|max:120',
            'persona.apellido_materno' => 'nullable|string|max:120',
            'persona.fecha_nacimiento' => 'nullable|date',
            'persona.edad' => 'nullable|integer|min:0|max:120',
            'persona.sexo' => 'nullable|in:M,F,O',
            'persona.curp' => 'nullable|string|max:18',
            'persona.telefono' => 'nullable|string|max:20',
            'persona.email' => 'nullable|email',
            'persona.direccion' => 'nullable|string',
            'documentos' => 'nullable|array',
            'documentos.*' => 'file|max:10240', // 10MB
        ]);

        return DB::transaction(function () use ($data, $request, $evento) {
            $personaData = $data['persona'];

            $persona = !empty($personaData['curp'])
                ? Persona::firstOrCreate(['curp' => $personaData['curp']], $personaData)
                : Persona::create($personaData);

            $registro = $evento->registros()->create([
                'persona_id' => $persona->id,
                'status' => 'pendiente',
            ]);

            if ($request->hasFile('documentos')) {
                foreach ($request->file('documentos') as $file) {
                    $path = $file->store('documentos', 'public');
                    Documento::create([
                        'evento_persona_id' => $registro->id,
                        'nombre' => $file->getClientOriginalName(),
                        'archivo' => $path,
                        'tipo' => $file->getClientMimeType(),
                    ]);
                }
            }

            return response()->json([
                'message' => 'Registro exitoso',
                'registro' => $registro->load('persona', 'documentos'),
            ], 201);
        });
    }
}
