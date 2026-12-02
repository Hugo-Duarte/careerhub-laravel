// A loopback stand-in for the Reed Jobseeker API, so the integration suite
// exercises the real backend adapter without any live provider request. All
// data is synthetic; the backend honours this base URL only when APP_ENV=testing.
import { createServer } from 'node:http'

const jobs = Array.from({ length: 30 }, (_, index) => {
  const jobId = 5001 + index
  return {
    jobId,
    employerId: 900,
    employerName: 'Synthetic Systems Ltd',
    jobTitle: `Synthetic Integration Engineer ${String(index + 1)}`,
    locationName: 'Testford',
    minimumSalary: 50000,
    maximumSalary: 60000.5,
    currency: 'GBP',
    date: '01/12/2026',
    expirationDate: '31/12/2026',
    jobDescription: '<p>Work on <strong>synthetic</strong> integrations &amp; APIs.</p>',
    jobUrl: `https://www.reed.co.uk/jobs/synthetic-integration-engineer/${String(jobId)}`,
  }
})

function detail(job) {
  return {
    ...job,
    yearlyMinimumSalary: job.minimumSalary,
    yearlyMaximumSalary: job.maximumSalary,
    salaryType: 'per annum',
    datePosted: job.date,
    contractType: 'Permanent',
    fullTime: true,
    partTime: false,
    applicationCount: 7,
    externalUrl: null,
    jobDescription:
      '<p>Work on <strong>synthetic</strong> integrations.</p><ul><li>PHP</li><li>PostgreSQL</li></ul><script>alert(1)</script>',
  }
}

function send(response, status, body) {
  response.writeHead(status, { 'Content-Type': 'application/json' })
  response.end(JSON.stringify(body))
}

export function startReedStub({ port, apiKey }) {
  const expectedAuthorization = `Basic ${Buffer.from(`${apiKey}:`).toString('base64')}`

  const server = createServer((request, response) => {
    if (request.headers.authorization !== expectedAuthorization) {
      send(response, 401, { message: 'Synthetic stub: invalid credentials.' })
      return
    }
    const url = new URL(request.url ?? '/', `http://127.0.0.1:${String(port)}`)

    if (url.pathname === '/api/1.0/search') {
      const keywords = (url.searchParams.get('keywords') ?? '').toLowerCase()
      const matches = keywords.includes('nothing') ? [] : jobs
      const skip = Number(url.searchParams.get('resultsToSkip') ?? '0')
      const take = Number(url.searchParams.get('resultsToTake') ?? '100')
      send(response, 200, {
        results: matches.slice(skip, skip + take),
        ambiguousLocations: [],
        totalResults: matches.length,
      })
      return
    }

    const match = /^\/api\/1\.0\/jobs\/(\d+)$/.exec(url.pathname)
    if (match) {
      const job = jobs.find((candidate) => candidate.jobId === Number(match[1]))
      if (job) {
        send(response, 200, detail(job))
      } else {
        send(response, 400, { message: 'The request is invalid.' })
      }
      return
    }

    send(response, 404, { message: 'Synthetic stub: not found.' })
  })

  server.listen(port, '127.0.0.1')
  return server
}
