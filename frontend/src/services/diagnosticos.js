export const gruposDiagnostico = ['Directores, coordinadores y encargados', 'Personal administrativo', 'Personal docente']

export function fechaLocal() {
  const fecha = new Date()
  return [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, '0'), String(fecha.getDate()).padStart(2, '0')].join('-')
}
