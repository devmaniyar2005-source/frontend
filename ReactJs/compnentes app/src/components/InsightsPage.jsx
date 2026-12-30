import responsiveLayout from '../assets/insight-responsive.svg'
import databaseChoices from '../assets/insight-database.svg'
import codeHabits from '../assets/insight-code-habits.svg'

const posts = [
  { date: '12 JUN 2026', read: '4 min read', title: 'Building a cleaner responsive layout', text: 'A practical approach to starting with content, designing for small screens, and scaling the interface without unnecessary complexity.', image: responsiveLayout, imageAlt: 'Responsive web layout shown across desktop, tablet, and phone screens' },
  { date: '28 MAY 2026', read: '5 min read', title: 'When to use MySQL instead of SQLite', text: 'Understanding the trade-offs between lightweight local storage and a more scalable server-based database.', image: databaseChoices, imageAlt: 'Illustration comparing a lightweight SQLite database with a connected database system' },
  { date: '09 MAY 2026', read: '3 min read', title: 'Small habits that improve project code', text: 'Naming, component structure, validation, and repeatable testing habits that make a growing project easier to maintain.', image: codeHabits, imageAlt: 'Code editor with tidy lines and a completed checklist' },
]

function InsightsPage() {
  return (
    <main className="inner-page">
      <section className="page-hero compact section-shell">
        <p className="eyebrow">Notes & insights</p>
        <h1>Ideas from the<br /><span>build process.</span></h1>
      </section>
      <section className="insights-grid section-shell">
        {posts.map((post, index) => (
          <article className="insight-card" key={post.title}>
            <div className="insight-art">
              <img src={post.image} alt={post.imageAlt} />
              <span>{String(index + 1).padStart(2, '0')}</span>
            </div>
            <div className="insight-meta"><span>{post.date}</span><span>{post.read}</span></div>
            <h2>{post.title}</h2>
            <p>{post.text}</p>
          </article>
        ))}
      </section>
    </main>
  )
}

export default InsightsPage
