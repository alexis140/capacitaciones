import api from '@/services/api'

export const openProtectedFile = async (endpoint, filename, preview = false) => {
  const previewWindow = preview ? window.open('about:blank', '_blank') : null

  try {
    const response = await api.get(endpoint, { responseType: 'blob' })
    const type = response.headers['content-type'] || 'application/octet-stream'
    const objectUrl = URL.createObjectURL(new Blob([response.data], { type }))

    if (preview && previewWindow) {
      previewWindow.location.href = objectUrl
    } else {
      previewWindow?.close()
      const link = document.createElement('a')
      link.href = objectUrl
      link.download = filename
      document.body.appendChild(link)
      link.click()
      link.remove()
    }

    window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000)
  } catch (error) {
    previewWindow?.close()
    const responseData = error.response?.data
    if (responseData instanceof Blob) {
      let message = ''
      try {
        const payload = JSON.parse(await responseData.text())
        message = payload.message || ''
      } catch {}
      if (message) throw new Error(message)
    }
    throw new Error(responseData?.message || error.message || 'No se pudo abrir el archivo')
  }
}

export function hasDocumentFile(path) {
  return Boolean(path) && !['diplomas/placeholder.pdf', 'evidencias/placeholder.pdf'].includes(path)
}
