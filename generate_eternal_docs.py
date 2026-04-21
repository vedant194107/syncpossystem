from docx import Document
from docx.shared import Pt, RGBColor
import os

def create_narrative():
    doc = Document()
    doc.add_heading('Zomato Eternal Form: Onboarding Narrative', 0)
    
    doc.add_heading('1. Use Case', level=1)
    p = doc.add_paragraph('SyncPOS is an integrated Restaurant Management System designed to streamline the lifecycle of online orders. The purpose of this onboarding is to establish a secure, real-time bridge between Zomato\'s order management system and our local POS infrastructure.')
    
    p = doc.add_paragraph()
    p.add_run('Core Functionality:').bold = True
    doc.add_paragraph('Order Injection: Automated ingestion of Zomato orders into the restaurant\'s billing queue.', style='List Bullet')
    doc.add_paragraph('Status Synchronization: Real-time callbacks (Received -> Preparing -> Dispatched) to update Zomato customers on their order progress.', style='List Bullet')
    doc.add_paragraph('Menu Management: Automated extraction and push of restaurant menus to ensure 100% data consistency.', style='List Bullet')
    
    doc.add_heading('2. Data Shared', level=1)
    p = doc.add_paragraph('We share only the minimum required Operational Data necessary to fulfill food delivery services. This includes:')
    
    p = doc.add_paragraph()
    p.add_run('Customer PII:').bold = True
    doc.add_paragraph('Name: For order identification and verification.', style='List Bullet')
    doc.add_paragraph('Phone Number: For active rider communication and customer support.', style='List Bullet')
    doc.add_paragraph('Delivery Address: For logistical fulfillment of the orders.', style='List Bullet')
    
    p = doc.add_paragraph()
    p.add_run('Transactional Metadata:').bold = True
    doc.add_paragraph('Order Items & Instructions: To ensure accurate food preparation.', style='List Bullet')
    doc.add_paragraph('Pricing & Totals: For financial reconciliation and tax compliance.', style='List Bullet')
    
    save_path = os.path.join(os.getcwd(), 'Zomato_Onboarding_Narrative.docx')
    doc.save(save_path)
    return save_path

def create_attestation():
    doc = Document()
    doc.add_heading('Startup Security Control Attestation: SyncPOS', 0)
    
    p = doc.add_paragraph()
    p.add_run('To: ').bold = True
    p.add_run('Zomato Eternal Security Review Team\n')
    p.add_run('Date: ').bold = True
    p.add_run('April 8, 2026\n')
    p.add_run('Subject: ').bold = True
    p.add_run('Attestation of Technical Security Controls in Lieu of ISO 27001 / SOC 2')
    
    doc.add_heading('1. Introduction', level=1)
    doc.add_paragraph('SyncPOS is currently in its rapid growth phase. While we have already initiated the internal processes required for ISO 27001 and SOC 2 certifications, we have not yet completed the third-party audit lifecycle. However, we have implemented Security by Design inspired by NIST and OWASP frameworks.')
    
    doc.add_heading('2. Technical Control Summary', level=1)
    doc.add_heading('A. Core Backend Security', level=2)
    doc.add_paragraph('Injection Safety: We utilize PDO (PHP Data Objects) with mandatory prepared statements for 100% of our database interactions.', style='List Bullet')
    doc.add_paragraph('Access Control: Every API hit from Zomato is validated against a unique, high-entropy X-API-KEY header.', style='List Bullet')
    
    doc.add_heading('B. Data Protection', level=2)
    doc.add_paragraph('Encryption in Transit: All data is transmitted via TLS 1.2/1.3 (HTTPS). Plaintext HTTP is strictly disabled.', style='List Bullet')
    doc.add_paragraph('PII Minimization: We only store minimum customer metadata. We do not process PCI/Card data.', style='List Bullet')
    
    doc.add_heading('3. Future Roadmap', level=1)
    doc.add_paragraph('SSO Integration: Planning migration to OAuth 2.0 / OpenID Connect.', style='List Bullet')
    doc.add_paragraph('SOC 2 Readiness: Expected Q4 2026.', style='List Bullet')
    
    doc.add_heading('4. Conclusion', level=1)
    p = doc.add_paragraph('The SyncPOS integration layer is SECURE and ready for the Zomato Sandbox Technical Evaluation.', style='Intense Quote')
    
    save_path = os.path.join(os.getcwd(), 'Zomato_Security_Attestation.docx')
    doc.save(save_path)
    return save_path

def create_arch():
    doc = Document()
    doc.add_heading('SyncPOS - Zomato Integration Architecture', 0)
    doc.add_paragraph('This document describes the technical architecture and data flow for the Zomato POS integration.')
    
    doc.add_heading('1. Data Flow Overview', level=1)
    doc.add_paragraph('Workflow 1: Zomato Order -> Public Internet (HTTPS) -> SyncPOS API Layer -> Security Middleware -> Database Storage.', style='List Number')
    doc.add_paragraph('Workflow 2: Admin Dashboard -> Superadmin Console -> Menu Sync Trigger -> Backend Push -> Zomato API.', style='List Number')
    
    doc.add_heading('2. Technical Stack', level=1)
    doc.add_paragraph('Backend: PHP 8.x with PDO Connectivity', style='List Bullet')
    doc.add_paragraph('Database: MySQL 8.0 (Innodb)', style='List Bullet')
    doc.add_paragraph('Security: X-API-KEY Header Validation & SSL Enforcement', style='List Bullet')
    
    save_path = os.path.join(os.getcwd(), 'Zomato_Architecture_Guide.docx')
    doc.save(save_path)
    return save_path

if __name__ == "__main__":
    p1 = create_narrative()
    p2 = create_attestation()
    p3 = create_arch()
    print(f"Generated documents at:\n{p1}\n{p2}\n{p3}")
