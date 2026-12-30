import { useEffect, useState } from 'react'
import Header from './components/Header.jsx'
import Navbar from './components/Navbar.jsx'
import Content from './components/Content.jsx'
import Footer from './components/Footer.jsx'
import ServicesPage from './components/ServicesPage.jsx'
import ProjectsPage from './components/ProjectsPage.jsx'
import InsightsPage from './components/InsightsPage.jsx'
import ContactPage from './components/ContactPage.jsx'
import './App.css'

function App() {
  const [page, setPage] = useState(() => window.location.hash || '#/')

  useEffect(() => {
    const handleHashChange = () => {
      setPage(window.location.hash || '#/')
      const sectionId = window.location.hash.slice(1)
      if (sectionId.startsWith('/')) {
        window.scrollTo({ top: 0, behavior: 'smooth' })
      } else {
        window.setTimeout(() => {
          document.getElementById(sectionId)?.scrollIntoView({ behavior: 'smooth' })
        }, 0)
      }
    }

    window.addEventListener('hashchange', handleHashChange)
    if (!window.location.hash) window.history.replaceState(null, '', '#/')
    return () => window.removeEventListener('hashchange', handleHashChange)
  }, [])

  let pageContent = <Content />
  if (page === '#/services') pageContent = <ServicesPage />
  if (page === '#/projects') pageContent = <ProjectsPage />
  if (page === '#/insights') pageContent = <InsightsPage />
  if (page === '#/contact') pageContent = <ContactPage />

  return (
    <div className="portfolio">
      <div className="top-bar">
        <Header />
        <Navbar />
      </div>
      {pageContent}
      <Footer />
    </div>
  )
}

export default App
