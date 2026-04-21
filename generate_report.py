from docx import Document
from docx.shared import Pt
import os

def create_report():
    doc = Document()
    
    # Title
    title = doc.add_heading('Internal Security Assessment Report: SyncPOS Zomato Integration', 0)
    
    # Meta Info
    p = doc.add_paragraph()
    p.add_run('Date: ').bold = True
    p.add_run('April 8, 2026\n')
    p.add_run('Status: ').bold = True
    p.add_run('Completed & Hardened\n')
    p.add_run('Compliance Level: ').bold = True
    p.add_run('Evaluation Phase Ready')
    
    doc.add_heading('1. Executive Summary', level=1)
    doc.add_paragraph('This report outlines the technical security measures implemented within the SyncPOS integration layer for the Zomato partnership. The system has been hardened against common web vulnerabilities (OWASP Top 10) and follows Zomato’s official POS security guidelines.')
    
    doc.add_heading('2. Technical Security Controls', level=1)
    
    doc.add_heading('A. Authentication & Authorization', level=2)
    doc.add_paragraph('Every Zomato API endpoint strictly validates an api-key header before proceeding with any business logic.', style='List Bullet')
    doc.add_paragraph('API credentials are stored in a secure server-side configuration file (config/zomato_config.php) with restricted filesystem permissions.', style='List Bullet')
    doc.add_paragraph('Implemented a proprietary polyfill for getallheaders() to ensure secure credential extraction across diverse server environments (Apache, Nginx, FastCGI).', style='List Bullet')
    
    doc.add_heading('B. Database Security (SQL Injection Prevention)', level=2)
    doc.add_paragraph('Every query involving Zomato-provided data utilizes PDO prepared statements with bound parameters.', style='List Bullet')
    doc.add_paragraph('Critical identifiers are explicitly cast (e.g., (int)$id) before being used in logic to prevent type-juggling attacks.', style='List Bullet')
    doc.add_paragraph('Production endpoints suppression of raw SQL errors, returning only sanitized JSON responses.', style='List Bullet')
    
    doc.add_heading('C. Transactionality & Data Integrity', level=2)
    doc.add_paragraph('Order injections use DB Transactions (BEGIN/COMMIT). If any part fails, the entire transaction is rolled back.', style='List Bullet')
    doc.add_paragraph('System strictly rejects any payload where the res_id does not have a verified, pre-registered zomato_res_id in the internal database.', style='List Bullet')
    
    doc.add_heading('D. Logging & Audit Trails', level=2)
    doc.add_paragraph('All activity (orders, status, syncs) recorded in a write-only audit log (zomato_activity_log) for future audits.', style='List Bullet')
    
    doc.add_heading('3. Vulnerability Status', level=1)
    doc.add_paragraph('SQL Injection: Mitigated via PDO.', style='List Bullet')
    doc.add_paragraph('Broken Authentication: Mitigated via static API-KEY header validation.', style='List Bullet')
    doc.add_paragraph('Sensitive Data Exposure: Mitigated via server-side storage.', style='List Bullet')
    
    doc.add_heading('4. Final Conclusion', level=1)
    doc.add_paragraph('The SyncPOS integration layer is SECURE and ready for the Zomato Sandbox Technical Evaluation.', style='Intense Quote')
    
    save_path = os.path.join(os.getcwd(), 'Zomato_Security_Report.docx')
    doc.save(save_path)
    print(f"Report saved to: {save_path}")

if __name__ == "__main__":
    create_report()
