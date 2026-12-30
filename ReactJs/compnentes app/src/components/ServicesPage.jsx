const services = [
  {
    number: '01',
    title: 'Responsive web development',
    text: 'Modern, mobile-first interfaces built with semantic HTML, CSS, JavaScript, and clean component structure.',
    tags: ['HTML / CSS', 'JavaScript', 'React', 'Responsive UI'],
  },
  {
    number: '02',
    title: 'Backend & database systems',
    text: 'Secure data workflows, CRUD operations, authentication foundations, and practical database-backed applications.',
    tags: ['PHP', 'Python', 'MySQL', 'SQLite'],
  },
  {
    number: '03',
    title: 'UI implementation',
    text: 'Turn product ideas and visual references into consistent pages, reusable components, and polished interactions.',
    tags: ['Tailwind CSS', 'DOM', 'jQuery', 'LocalStorage'],
  },
]

function ServicesPage() {
  return (
    <main className="inner-page">
      <section className="page-hero section-shell">
        <p className="eyebrow">Services & capabilities</p>
        <h1>From interface to <span>working system.</span></h1>
        <p>I combine frontend craft with practical backend and database knowledge to build useful digital experiences.</p>
      </section>
      <section className="service-list section-shell">
        {services.map((service) => (
          <article className="service-row" key={service.number}>
            <span className="service-number">{service.number}</span>
            <div>
              <h2>{service.title}</h2>
              <p>{service.text}</p>
            </div>
            <div className="service-tags">
              {service.tags.map((tag) => <span key={tag}>{tag}</span>)}
            </div>
          </article>
        ))}
      </section>
      <section className="process-band section-shell">
        <p className="eyebrow">How I work</p>
        <div className="process-grid">
          <article><span>01</span><h3>Understand</h3><p>Clarify goals, users, content, and technical needs.</p></article>
          <article><span>02</span><h3>Build</h3><p>Create the layout, logic, interactions, and data flow.</p></article>
          <article><span>03</span><h3>Refine</h3><p>Test responsive behavior, fix issues, and improve usability.</p></article>
        </div>
      </section>
    </main>
  )
}

export default ServicesPage
