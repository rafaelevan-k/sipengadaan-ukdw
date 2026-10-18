import { jsPDF } from 'jspdf'
import { autoTable } from 'jspdf-autotable'
import type { ProcurementReportMeta } from '../stores/laporanPengadaan.store'

type Analytics = ProcurementReportMeta['analytics']
type ReportSnapshot = Pick<ProcurementReportMeta, 'analytics' | 'generated_at'>

const GREEN = '#2F6B3F'
const INK = '#1F2937'
const MUTED = '#64748B'
const PALE = '#EFF5F0'
const COLORS = [GREEN, '#3B82F6', '#F59E0B']
const money = (value: number) =>
  `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value)}`
const count = (value: number) => new Intl.NumberFormat('id-ID').format(value)
const round = (value: number) => Math.round((value + Number.EPSILON) * 100) / 100

export function procurementBudgetTotals(units: Analytics['units']) {
  const budget = round(units.reduce((sum, unit) => sum + unit.budget_value, 0))
  const used = round(units.reduce((sum, unit) => sum + unit.value_numeric, 0))
  return { budget, used, remaining: round(budget - used) }
}

/** Draw from the API snapshot, never from the screen or the paginated archive rows. */
export function createProcurementReportPdf(snapshot: ReportSnapshot, logoDataUrl: string) {
  const { analytics, generated_at: generatedAt } = snapshot
  const { units, categories, period_trend: trend, period: year } = analytics
  const totals = procurementBudgetTotals(units)
  const doc = new jsPDF({ unit: 'mm', format: 'a4', compress: true })
  doc.setProperties({
    title: `Laporan Pengadaan dan Sisa Anggaran ${year}`,
    subject: 'Ringkasan seluruh unit dan analitik pengadaan',
    author: 'Sistem Informasi Pengadaan Barang UKDW',
  })

  const text = (label: string, x: number, y: number, size = 9, color = INK, bold = false) => {
    doc
      .setFont('helvetica', bold ? 'bold' : 'normal')
      .setFontSize(size)
      .setTextColor(color)
    doc.text(label, x, y)
  }
  const wrapped = (label: string, x: number, y: number, width: number, size = 8) => {
    doc.setFont('helvetica', 'normal').setFontSize(size).setTextColor(MUTED)
    doc.text(doc.splitTextToSize(label, width), x, y)
  }
  const heading = (title: string, subtitle: string) => {
    text(title, 15, 40, 16, GREEN, true)
    wrapped(subtitle, 15, 47, 180)
  }
  const tableBase = {
    margin: { top: 37, bottom: 20, left: 15, right: 15 },
    styles: {
      font: 'helvetica',
      fontSize: 8,
      cellPadding: 3,
      textColor: INK,
      overflow: 'linebreak' as const,
    },
    headStyles: { fillColor: GREEN, textColor: '#FFFFFF', fontStyle: 'bold' as const },
    alternateRowStyles: { fillColor: '#F5F8F5' },
    rowPageBreak: 'avoid' as const,
  }

  heading(
    'Laporan Pengadaan & Sisa Anggaran',
    `Tahun anggaran ${year} | Seluruh unit | ${count(units.length)} unit`,
  )
  const summary = [
    ['TOTAL ANGGARAN', totals.budget],
    ['TERPAKAI / REALISASI PO', totals.used],
    ['SISA ANGGARAN', totals.remaining],
  ] as const
  summary.forEach(([label, amount], index) => {
    const x = 15 + index * 61
    doc.setFillColor(PALE).rect(x, 56, 58, 27, 'F')
    text(label, x + 4, 64, 7, MUTED, true)
    const value = money(amount)
    doc.setFont('helvetica', 'bold').setFontSize(12)
    const size = Math.min(12, (50 / Math.max(doc.getTextWidth(value), 1)) * 12)
    text(value, x + 4, 75, size, amount < 0 ? '#BE123C' : GREEN, true)
  })
  wrapped(
    'Dasar perhitungan: terpakai mengikuti realisasi PO pada grafik laporan (nilai invoice; jika belum ada, estimasi permohonan). Periode mengikuti tahun pengajuan. Nilai ini bukan total pembayaran kas.',
    15,
    92,
    180,
  )
  wrapped(
    'Sisa = anggaran - terpakai. Sisa negatif menunjukkan kelebihan penggunaan. Unit tanpa anggaran tercatat tetap ditampilkan.',
    15,
    106,
    180,
  )
  text('Rincian anggaran setiap unit', 15, 122, 11, INK, true)

  autoTable(doc, {
    ...tableBase,
    startY: 128,
    head: [
      [
        {
          content: 'No.',
          styles: { cellPadding: { top: 3, bottom: 3, left: 1, right: 1 }, halign: 'center' },
        },
        'Unit',
        'Anggaran',
        'Terpakai (PO)',
        'Sisa',
        'Serapan',
      ],
    ],
    body: units.length
      ? units.map((unit, index) => [
          index + 1,
          unit.name,
          money(unit.budget_value),
          money(unit.value_numeric),
          money(round(unit.budget_value - unit.value_numeric)),
          unit.budget_value > 0
            ? `${count(round((unit.value_numeric / unit.budget_value) * 100))}%`
            : '-',
        ])
      : [[{ content: 'Belum ada data unit pada periode ini.', colSpan: 6 }]],
    foot: [
      [
        '',
        'TOTAL',
        money(totals.budget),
        money(totals.used),
        money(totals.remaining),
        totals.budget > 0 ? `${count(round((totals.used / totals.budget) * 100))}%` : '-',
      ],
    ],
    showFoot: 'lastPage',
    footStyles: { fillColor: PALE, textColor: INK, fontStyle: 'bold' },
    columnStyles: {
      0: { cellWidth: 9, cellPadding: { top: 3, bottom: 3, left: 1, right: 1 }, halign: 'center' },
      1: { cellWidth: 45 },
      2: { cellWidth: 34, halign: 'right' },
      3: { cellWidth: 34, halign: 'right' },
      4: { cellWidth: 34, halign: 'right' },
      5: { cellWidth: 24, halign: 'right' },
    },
    didParseCell: (data) => {
      if (data.section === 'body' && data.column.index === 4) {
        const unit = units[data.row.index]
        if (unit && unit.value_numeric > unit.budget_value) data.cell.styles.textColor = '#BE123C'
      }
    },
  })

  doc.addPage()
  heading(
    'Pengadaan Berdasarkan Unit',
    `Realisasi PO dibandingkan anggaran unit tahun ${year}. Batang menunjukkan serapan hingga 100%.`,
  )
  autoTable(doc, {
    ...tableBase,
    startY: 57,
    head: [['Unit', 'Realisasi PO / Anggaran', 'Serapan']],
    body: units.length
      ? units.map((unit) => [
          unit.name,
          `${money(unit.value_numeric)} / ${money(unit.budget_value)}`,
          unit.budget_value > 0
            ? `${count(round((unit.value_numeric / unit.budget_value) * 100))}%`
            : 'Tanpa anggaran',
        ])
      : [[{ content: 'Belum ada data unit pada periode ini.', colSpan: 3 }]],
    columnStyles: {
      0: { cellWidth: 63 },
      1: {
        cellWidth: 85,
        minCellHeight: 18,
        cellPadding: { top: 3, right: 3, bottom: 10, left: 3 },
      },
      2: { cellWidth: 32, halign: 'right' },
    },
    didDrawCell: (data) => {
      if (data.section !== 'body' || data.column.index !== 1) return
      const unit = units[data.row.index]
      if (!unit) return
      const x = data.cell.x + 3
      const y = data.cell.y + data.cell.height - 7
      const width = data.cell.width - 6
      doc.setFillColor('#E2E8F0').rect(x, y, width, 3, 'F')
      const ratio =
        unit.budget_value > 0 ? Math.min(1, Math.max(0, unit.value_numeric / unit.budget_value)) : 0
      if (ratio > 0)
        doc
          .setFillColor(unit.value_numeric > unit.budget_value ? '#BE123C' : GREEN)
          .rect(x, y, width * ratio, 3, 'F')
    },
  })

  doc.addPage()
  heading(
    'Kategori Barang Pengadaan',
    `Komposisi jumlah item yang sudah memiliki PO pada tahun ${year}.`,
  )
  const totalItems = categories.reduce((sum, category) => sum + category.item_count, 0)
  const cx = 53,
    cy = 91,
    radius = 27
  if (totalItems === 0) doc.setFillColor('#E2E8F0').circle(cx, cy, radius, 'F')
  let angle = -Math.PI / 2
  categories.forEach((category, index) => {
    const arc = totalItems > 0 ? (category.item_count / totalItems) * Math.PI * 2 : 0
    const segments = Math.ceil(arc / 0.025)
    doc.setFillColor(COLORS[index % COLORS.length]!)
    if (segments > 0) {
      // Fill each sector as one path to avoid visible seams between tiny triangles.
      const lines: number[][] = []
      let previousX = 0
      let previousY = 0
      for (let step = 0; step <= segments; step++) {
        const pointAngle = angle + (arc * step) / segments
        const x = Math.cos(pointAngle) * radius
        const y = Math.sin(pointAngle) * radius
        lines.push([x - previousX, y - previousY])
        previousX = x
        previousY = y
      }
      doc.lines(lines, cx, cy, [1, 1], 'F', true)
    }
    angle += arc
    const y = 72 + index * 18
    doc.rect(96, y - 3, 3, 3, 'F')
    text(category.label, 103, y, 10, INK, true)
    const percentage = totalItems > 0 ? round((category.item_count / totalItems) * 100) : 0
    text(`${count(category.item_count)} item (${count(percentage)}%)`, 103, y + 6, 9, MUTED)
  })
  doc.setFillColor('#FFFFFF').circle(cx, cy, 18, 'F')
  doc.setFont('helvetica', 'bold').setFontSize(13).setTextColor(INK)
  doc.text(count(totalItems), cx, cy, { align: 'center' })
  doc.setFont('helvetica', 'normal').setFontSize(8).setTextColor(MUTED)
  doc.text('total item', cx, cy + 6, { align: 'center' })
  if (!totalItems) text('Belum ada item pengadaan dengan PO.', 15, 130, 9, MUTED)

  // Keep a consistent scale across continuation pages, with readable labels for every year.
  const maximum = Math.max(0, ...trend.map((period) => period.value_numeric))
  const trendChunks = Array.from({ length: Math.max(1, Math.ceil(trend.length / 6)) }, (_, index) =>
    trend.slice(index * 6, index * 6 + 6),
  )
  trendChunks.forEach((periods, chunkIndex) => {
    if (chunkIndex > 0) doc.addPage()
    const top = chunkIndex === 0 ? 148 : 40
    text(
      `Tren Nilai Pengadaan per Periode${chunkIndex > 0 ? ' (lanjutan)' : ''}`,
      15,
      top,
      13,
      GREEN,
      true,
    )
    wrapped(
      'Realisasi PO per tahun anggaran; periode mengikuti Monitoring Anggaran. Nominal dalam rupiah.',
      15,
      top + 7,
      180,
    )
    if (!periods.length) {
      text('Belum ada periode anggaran.', 15, top + 24, 9, MUTED)
      return
    }
    const baseline = top + 104
    const chartHeight = 70
    doc.setDrawColor('#CBD5E1').setLineWidth(0.2)
    for (let tick = 0; tick <= 4; tick++) {
      const y = baseline - (tick / 4) * chartHeight
      doc.line(15, y, 195, y)
    }
    const columnWidth = 180 / periods.length
    periods.forEach((period, index) => {
      const x = 15 + index * columnWidth + columnWidth / 2
      const height = maximum > 0 ? (Math.max(0, period.value_numeric) / maximum) * chartHeight : 0
      doc.setFillColor(period.year === year ? GREEN : '#91B69A')
      if (height > 0) doc.rect(x - 8, baseline - height, 16, height, 'F')
      doc.setFont('helvetica', 'bold').setFontSize(7).setTextColor(INK)
      // Exact amounts are wrapped within their column, even for large budgets.
      doc.text(
        doc.splitTextToSize(money(period.value_numeric), columnWidth - 3),
        x,
        baseline - height - 7,
        { align: 'center' },
      )
      doc.setFontSize(9)
      doc.text(String(period.year), x, baseline + 7, { align: 'center' })
    })
  })

  const date = new Date(generatedAt)
  const dateLabel = Number.isNaN(date.getTime())
    ? '-'
    : new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
      }).format(date)
  const pageCount = doc.getNumberOfPages()
  for (let page = 1; page <= pageCount; page++) {
    doc.setPage(page)
    // Preserve the crest's 325:421 aspect ratio and reuse the same image on every page.
    doc.addImage(logoDataUrl, 'PNG', 15, 9, (17 * 325) / 421, 17, 'ukdw-logo')
    doc.setFont('helvetica', 'bold').setFontSize(10).setTextColor(GREEN)
    doc.text('Universitas Kristen Duta Wacana', 105, 16, { align: 'center' })
    doc.setFontSize(8)
    doc.text('Biro Administrasi dan Keuangan', 195, 16, { align: 'right' })
    doc.setFont('helvetica', 'normal').setFontSize(8).setTextColor(MUTED)
    doc.text(`LAPORAN PENGADAAN  |  ${year}`, 105, 23, { align: 'center' })
    doc.setDrawColor('#CBD5E1').setLineWidth(0.2).line(15, 28, 195, 28)
    doc.line(15, 281, 195, 281)
    text(`Data diambil: ${dateLabel} WIB`, 15, 287, 7, MUTED)
    doc.setFontSize(7).setTextColor(MUTED)
    doc.text(`Halaman ${page} / ${pageCount}`, 195, 287, { align: 'right' })
  }
  return doc
}
